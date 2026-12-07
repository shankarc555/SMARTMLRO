<?php

namespace App\Services;

use App\Models\ComplianceGovernanceAuditLog;
use App\Models\KycCustomer;
use App\Models\KycCustomerAuditLog;
use App\Models\KycCustomerImport;
use App\Models\KycCustomerReviewLog;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

final class CustomerImportProcessor
{
    public function __construct(private CustomerImportSpreadsheetParser $parser)
    {
    }

    public function process(
        int $organizationId,
        int $importId,
        ?int $actorId,
        ?string $ipAddress,
        ?string $userAgent,
        string $expectedStatus = 'ready',
    ): void {
        $progressKey = "customer-import:{$organizationId}:{$importId}";
        $progressCache = Cache::store('import_progress');
        $progressCache->put($progressKey, ['processed' => 0, 'total' => 0], now()->addMinutes(30));
        DB::transaction(function () use ($organizationId, $importId, $actorId, $ipAddress, $userAgent, $expectedStatus): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $record = KycCustomerImport::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($importId);
            if ($record->status !== $expectedStatus || !$record->storage_path) {
                throw new RuntimeException('The import is no longer available for processing.');
            }

            $parsed = $this->readFile($record);
            $mapping = $record->column_mapping ?? [];
            $rowErrors = $record->row_errors ?? [];
            $errorsByLine = [];
            foreach ($rowErrors as $error) {
                $errorsByLine[(int) ($error['line'] ?? 0)] = $error;
            }

            $providedReferences = [];
            $linesWithErrors = array_fill_keys(array_keys($errorsByLine), true);
            foreach ($parsed['rows'] as $row) {
                if (isset($linesWithErrors[(int) $row['line']])) {
                    continue;
                }
                $reference = trim((string) ($this->mappedValues($row['values'], $mapping)['customer_reference'] ?? ''));
                if ($reference !== '') {
                    $providedReferences[] = mb_strtolower($reference);
                }
            }

            $existingReferences = [];
            foreach (array_chunk(array_values(array_unique($providedReferences)), 500) as $chunk) {
                foreach (DB::table('kyc_customers')->where('organization_id', $organizationId)
                    ->whereIn(DB::raw('LOWER(customer_reference)'), $chunk)
                    ->pluck('customer_reference') as $reference) {
                    $existingReferences[mb_strtolower((string) $reference)] = true;
                }
            }

            foreach ($parsed['rows'] as $row) {
                $line = (int) $row['line'];
                if (isset($linesWithErrors[$line])) {
                    continue;
                }
                $reference = trim((string) ($this->mappedValues($row['values'], $mapping)['customer_reference'] ?? ''));
                if ($reference !== '' && isset($existingReferences[mb_strtolower($reference)])) {
                    $errorsByLine[$line] = [
                        'line' => $line,
                        'messages' => ['Customer reference was added to this organization after the mapping was checked. Review the mapping and try again.'],
                    ];
                    $linesWithErrors[$line] = true;
                }
            }

            $missingReferenceCount = 0;
            $reservedReferences = [];
            foreach ($parsed['rows'] as $row) {
                if (isset($linesWithErrors[(int) $row['line']])) {
                    continue;
                }
                $reference = trim((string) ($this->mappedValues($row['values'], $mapping)['customer_reference'] ?? ''));
                if ($reference === '') {
                    $missingReferenceCount++;
                } else {
                    $reservedReferences[] = mb_strtolower($reference);
                }
            }
            $generatedReferences = $this->uniqueReferences($organizationId, $missingReferenceCount, $reservedReferences);
            $generatedReferenceIndex = 0;
            $imported = 0;
            $progressProcessed = 0;
            $progressCache = Cache::store('import_progress');
            $progressKey = "customer-import:{$organizationId}:{$importId}";
            $progressCache->put($progressKey, ['processed' => 0, 'total' => count($parsed['rows'])], now()->addMinutes(30));

            foreach ($parsed['rows'] as $row) {
                $line = (int) $row['line'];
                if (isset($linesWithErrors[$line])) {
                    $progressProcessed++;
                    if ($progressProcessed % 20 === 0 || $progressProcessed === count($parsed['rows'])) {
                        $progressCache->put($progressKey, ['processed' => $progressProcessed, 'total' => count($parsed['rows'])], now()->addMinutes(30));
                    }
                    continue;
                }

                $data = $this->mappedValues($row['values'], $mapping);
                foreach ($data as $field => $value) {
                    if (is_string($value)) {
                        $data[$field] = trim($value) === '' ? null : trim($value);
                    }
                }
                $customerType = strtolower((string) $data['customer_type']);
                $data['customer_type'] = $customerType;
                if ($customerType === 'individual') {
                    $data['incorporation_date'] = null;
                    $data['country_of_incorporation'] = null;
                } else {
                    $data['date_of_birth'] = null;
                    $data['nationality'] = null;
                    $data['given_name'] = null;
                    $data['middle_name'] = null;
                    $data['family_name'] = null;
                }
                $reference = trim((string) ($data['customer_reference'] ?? ''));
                if ($reference === '') {
                    $reference = $generatedReferences[$generatedReferenceIndex++];
                }
                unset($data['customer_reference']);

                try {
                    $customer = KycCustomer::create(array_merge($data, [
                        'organization_id' => $organizationId,
                        'customer_reference' => $reference,
                        'kyc_status' => 'pending',
                        'risk_rating' => 'pending',
                        'created_by' => $actorId,
                    ]));
                } catch (\Illuminate\Database\QueryException $exception) {
                    if (!$this->isUniqueConstraintViolation($exception)) {
                        throw $exception;
                    }
                    $errorsByLine[$line] = [
                        'line' => $line,
                        'messages' => ['Customer reference was created while this import was processing. Review the mapping and try again.'],
                    ];
                    $progressProcessed++;
                    if ($progressProcessed % 20 === 0 || $progressProcessed === count($parsed['rows'])) {
                        $progressCache->put($progressKey, ['processed' => $progressProcessed, 'total' => count($parsed['rows'])], now()->addMinutes(30));
                    }
                    continue;
                }

                KycCustomerAuditLog::create([
                    'organization_id' => $organizationId,
                    'customer_id' => $customer->id,
                    'user_id' => $actorId,
                    'action' => 'customer_record_imported',
                    'metadata' => ['changed_fields' => array_values(array_keys($data)), 'import_id' => $record->id],
                    'ip_address' => $ipAddress,
                    'user_agent' => $userAgent,
                ]);
                KycCustomerReviewLog::create([
                    'organization_id' => $organizationId,
                    'customer_id' => $customer->id,
                    'user_id' => $actorId,
                    'action' => 'customer_record_imported',
                    'to_status' => 'pending',
                ]);
                $imported++;
                $progressProcessed++;
                if ($progressProcessed % 20 === 0 || $progressProcessed === count($parsed['rows'])) {
                    $progressCache->put($progressKey, ['processed' => $progressProcessed, 'total' => count($parsed['rows'])], now()->addMinutes(30));
                }
            }

            $errors = array_values($errorsByLine);
            usort($errors, fn (array $a, array $b): int => $a['line'] <=> $b['line']);
            $failed = count($errors);
            $record->update([
                'status' => 'completed',
                'total_rows' => count($parsed['rows']),
                'processed_rows' => count($parsed['rows']),
                'imported_rows' => $imported,
                'failed_rows' => $failed,
                'row_errors' => $errors,
                'completed_at' => now(),
                'processing_started_at' => null,
                'processing_error' => null,
                'expires_at' => $failed > 0 ? now()->addDays(7) : now()->addDay(),
            ]);
            ComplianceGovernanceAuditLog::create([
                'organization_id' => $organizationId,
                'subject_type' => 'customer_import',
                'subject_id' => $record->id,
                'user_id' => $actorId,
                'action' => 'customer_import_completed',
                'metadata' => ['total_rows' => count($parsed['rows']), 'imported_rows' => $imported, 'failed_rows' => $failed],
                'created_at' => now(),
            ]);
        }, 3);

        $fresh = KycCustomerImport::where('organization_id', $organizationId)->findOrFail($importId);
        $progressCache->forget($progressKey);
        if ($fresh->storage_path && $fresh->failed_rows === 0 && Storage::disk('local')->delete($fresh->storage_path)) {
            $fresh->update(['storage_path' => null, 'expires_at' => null]);
        }
    }

    private function readFile(KycCustomerImport $import): array
    {
        if (!$import->storage_path || !Storage::disk('local')->exists($import->storage_path)) {
            throw new RuntimeException('The encrypted source file is no longer available. Upload it again.');
        }
        try {
            $contents = Crypt::decryptString(Storage::disk('local')->get($import->storage_path));
        } catch (Throwable) {
            throw new RuntimeException('The encrypted source file could not be decrypted. Check the application encryption key before retrying.');
        }
        return $this->parser->parse($contents, $import->file_type);
    }

    private function mappedValues(array $row, array $mapping): array
    {
        $data = [];
        foreach ($mapping as $field => $header) {
            if (is_string($field) && is_string($header) && $header !== '') {
                $data[$field] = $row[$header] ?? null;
            }
        }
        return $data;
    }

    private function uniqueReferences(int $organizationId, int $count, array $reservedReferences): array
    {
        $references = [];
        $reserved = array_fill_keys($reservedReferences, true);
        while (count($references) < $count) {
            $candidateCount = min(500, max(20, ($count - count($references)) * 2));
            $candidates = [];
            while (count($candidates) < $candidateCount) {
                $reference = 'KYC-' . strtoupper(Str::random(10));
                $lower = mb_strtolower($reference);
                if (!isset($reserved[$lower])) {
                    $reserved[$lower] = true;
                    $candidates[$lower] = $reference;
                }
            }
            $existing = [];
            foreach (array_chunk(array_keys($candidates), 500) as $chunk) {
                foreach (DB::table('kyc_customers')->where('organization_id', $organizationId)
                    ->whereIn(DB::raw('LOWER(customer_reference)'), $chunk)->pluck('customer_reference') as $value) {
                    $existing[mb_strtolower((string) $value)] = true;
                }
            }
            foreach ($candidates as $lower => $reference) {
                if (isset($existing[$lower])) {
                    unset($reserved[$lower]);
                    continue;
                }
                $references[] = $reference;
                if (count($references) >= $count) {
                    break;
                }
            }
        }
        return $references;
    }

    private function isUniqueConstraintViolation(\Illuminate\Database\QueryException $exception): bool
    {
        $sqlState = (string) ($exception->errorInfo[0] ?? '');
        $driverCode = (int) ($exception->errorInfo[1] ?? 0);
        $message = strtolower($exception->getMessage());
        return $sqlState === '23505'
            || $driverCode === 1062
            || ($driverCode === 19 && str_contains($message, 'unique constraint failed'));
    }
}
