<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessKycCustomerImport;
use App\Models\ComplianceGovernanceAuditLog;
use App\Models\KycCustomerImport;
use App\Services\CustomerImportSpreadsheetParser;
use App\Services\CustomerImportProcessor;
use App\Services\OrganizationPermissionService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class KycCustomerImportController extends Controller
{
    private const FIELDS = [
        'customer_reference' => 'Customer reference',
        'customer_type' => 'Customer type',
        'legal_name' => 'Legal name',
        'given_name' => 'Given name',
        'middle_name' => 'Middle name',
        'family_name' => 'Family name',
        'trading_name' => 'Trading name',
        'date_of_birth' => 'Date of birth',
        'incorporation_date' => 'Incorporation date',
        'nationality' => 'Nationality',
        'country_of_incorporation' => 'Country of incorporation',
        'email' => 'Email',
        'phone' => 'Phone',
        'id_document_type' => 'Identity document type',
        'id_number' => 'Identity or registration number',
        'id_expiry_date' => 'Identity document expiry date',
    ];

    public function __construct(
        private CustomerImportSpreadsheetParser $parser,
        private OrganizationPermissionService $permissions,
        private CustomerImportProcessor $processor,
    ) {}

    public function index(Request $request)
    {
        $imports = KycCustomerImport::with('creator')
            ->where('organization_id', $this->organizationId($request))
            ->latest()->paginate(20)->withQueryString();
        return view('kyc.customers.imports.index', compact('imports'));
    }

    public function create()
    {
        return view('kyc.customers.imports.create', ['fields' => self::FIELDS]);
    }

    public function template()
    {
        $headers = array_keys(self::FIELDS);
        return response()->streamDownload(function () use ($headers): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, $headers);
            fclose($output);
        }, 'smartmlro-customer-import-template.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function upload(Request $request)
    {
        $request->validate(['customer_file' => ['required', 'file', 'max:5120']]);
        $file = $request->file('customer_file');
        $extension = strtolower((string) $file->getClientOriginalExtension());
        if (!in_array($extension, ['csv', 'xlsx'], true)) {
            throw ValidationException::withMessages(['customer_file' => 'Choose a CSV or Excel workbook (.xlsx) file.']);
        }
        $contents = file_get_contents($file->getRealPath());
        if ($contents === false || $contents === '') {
            throw ValidationException::withMessages(['customer_file' => 'The selected file is empty or could not be read.']);
        }
        $organizationId = $this->organizationId($request);
        try {
            $parsed = $this->parser->parse($contents, $extension);
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['customer_file' => $exception->getMessage()]);
        }

        $path = 'kyc-imports/' . $organizationId . '/' . Str::uuid() . '.enc';
        if (!Storage::disk('local')->put($path, Crypt::encryptString($contents))) {
            Storage::disk('local')->delete($path);
            return back()->withErrors(['customer_file' => 'The upload could not be stored securely. Please try again.']);
        }

        try {
            $import = DB::transaction(function () use ($request,$organizationId,$extension,$path,$parsed): KycCustomerImport {
                $import = KycCustomerImport::create([
                    'organization_id' => $organizationId,
                    'created_by' => $request->user()->id,
                    'status' => 'staged',
                    'file_type' => $extension,
                    'storage_path' => $path,
                    'total_rows' => count($parsed['rows']),
                    'expires_at' => now()->addDay(),
                ]);
                ComplianceGovernanceAuditLog::create([
                    'organization_id' => $organizationId, 'subject_type' => 'customer_import', 'subject_id' => $import->id,
                    'user_id' => $request->user()->id, 'action' => 'customer_import_staged',
                    'metadata' => ['row_count' => count($parsed['rows']), 'file_type' => $extension], 'created_at' => now(),
                ]);
                return $import;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('kyc.customers.imports.map', $import->id)
            ->with('success', 'File stored encrypted. Map its columns to customer fields to review the import.');
    }

    public function map(Request $request, int $import)
    {
        $record = $this->findImport($request, $import);
        $this->ensureActive($record);
        abort_unless(in_array($record->status, ['staged', 'ready', 'failed'], true), 404);
        $parsed = $this->readFile($record);
        $suggested = $record->column_mapping ?? $this->suggestMapping($parsed['headers']);
        $sample = array_slice($parsed['rows'], 0, 8);
        return view('kyc.customers.imports.map', [
            'import' => $record, 'headers' => $parsed['headers'], 'sample' => $sample,
            'fields' => self::FIELDS, 'mapping' => $suggested,
        ]);
    }

    public function reviewMapping(Request $request, int $import)
    {
        $record = $this->findImport($request, $import);
        $this->ensureActive($record);
        abort_unless(in_array($record->status, ['staged', 'ready', 'failed'], true), 404);
        $parsed = $this->readFile($record);
        $input = $request->input('column_mapping', []);
        if (!is_array($input)) throw ValidationException::withMessages(['column_mapping' => 'Choose a valid column mapping.']);
        $mapping = [];
        foreach (self::FIELDS as $field => $_label) {
            $header = $input[$field] ?? '';
            if (!is_string($header) || ($header !== '' && !in_array($header, $parsed['headers'], true))) {
                throw ValidationException::withMessages(['column_mapping.' . $field => 'Select a column from this file.']);
            }
            if ($header !== '') $mapping[$field] = $header;
        }
        foreach (['customer_type', 'legal_name'] as $required) {
            if (empty($mapping[$required])) throw ValidationException::withMessages(['column_mapping.' . $required => self::FIELDS[$required] . ' must be mapped.']);
        }
        if (count(array_unique($mapping)) !== count($mapping)) {
            throw ValidationException::withMessages(['column_mapping' => 'Map each source column to only one customer field.']);
        }

        $analysis = $this->analyzeRows($parsed['rows'], $mapping, $this->organizationId($request));
        $record->update([
            'status' => 'ready', 'column_mapping' => $mapping,
            'total_rows' => count($parsed['rows']), 'failed_rows' => $analysis['failed_count'],
            'row_errors' => $analysis['errors'], 'expires_at' => now()->addDay(),
            'processing_error' => null, 'processing_started_at' => null,
            'processed_rows' => 0, 'imported_rows' => 0, 'confirmed_by' => null, 'confirmed_at' => null,
        ]);
        return redirect()->route('kyc.customers.imports.show', $record->id)
            ->with('success', 'Mapping checked. Review the validation summary before importing.');
    }

    public function show(Request $request, int $import)
    {
        $record = $this->findImport($request, $import);
        $this->ensureActive($record);
        if ($record->status === 'staged') return redirect()->route('kyc.customers.imports.map', $record->id);
        $parsed = $record->status === 'ready' && $record->storage_path
            ? $this->readFile($record)
            : ['rows' => []];
        $preview = [];
        if ($record->status === 'ready') {
            foreach (array_slice($parsed['rows'], 0, 8) as $row) {
                $values = $this->mappedValues($row['values'], $record->column_mapping ?? []);
                $preview[] = ['line' => $row['line'], 'legal_name' => $values['legal_name'] ?? '', 'customer_type' => $values['customer_type'] ?? '', 'customer_reference' => $values['customer_reference'] ?? ''];
            }
        }
        $canDownloadCorrection = in_array($record->status, ['ready', 'completed'], true)
            && $record->failed_rows > 0
            && $record->storage_path !== null
            && $record->expires_at?->isFuture()
            && ((int) $record->created_by === (int) $request->user()->id
                || $this->permissions->allows((string) $request->attributes->get('organizationRole'), 'customers.identity.view'));
        $progress = in_array($record->status, ['queued', 'processing'], true)
            ? cache()->store('import_progress')->get("customer-import:{$record->organization_id}:{$record->id}")
            : null;
        return view('kyc.customers.imports.show', compact('record', 'preview', 'canDownloadCorrection', 'progress'));
    }

    public function confirm(Request $request, int $import)
    {
        $validated = $request->validate(['confirm' => ['required', 'accepted']]);
        $record = $this->findImport($request, $import);
        if ($record->status === 'completed') return redirect()->route('kyc.customers.imports.index')->with('success', 'This import has already completed.');
        if (in_array($record->status, ['queued', 'processing'], true)) {
            return redirect()->route('kyc.customers.imports.show', $record->id)
                ->with('success', 'This import is already queued or processing.');
        }
        $this->ensureActive($record);
        abort_unless($record->status === 'ready', 404);
        $organizationId = $this->organizationId($request);
        $actorId = (int) $request->user()->id;

        $threshold = max(1, (int) config('customer_imports.async_threshold', 500));
        if ($record->total_rows >= $threshold && config('queue.default') !== 'sync') {
            $queued = DB::transaction(function () use ($organizationId, $record, $actorId): bool {
                DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
                $locked = KycCustomerImport::where('organization_id', $organizationId)
                    ->lockForUpdate()->findOrFail($record->id);
                if ($locked->status !== 'ready' || !$locked->storage_path) {
                    return false;
                }
                $locked->update([
                    'status' => 'queued',
                    'confirmed_by' => $actorId,
                    'confirmed_at' => now(),
                    'processing_started_at' => null,
                    'processing_error' => null,
                    'processed_rows' => 0,
                    'imported_rows' => 0,
                ]);
                ComplianceGovernanceAuditLog::create([
                    'organization_id' => $organizationId,
                    'subject_type' => 'customer_import',
                    'subject_id' => $locked->id,
                    'user_id' => $actorId,
                    'action' => 'customer_import_queued',
                    'metadata' => ['total_rows' => $locked->total_rows],
                    'created_at' => now(),
                ]);

                return true;
            });
            if (!$queued) {
                return redirect()->route('kyc.customers.imports.show', $record->id)
                    ->with('success', 'This import was already confirmed or is no longer ready.');
            }
            try {
                ProcessKycCustomerImport::dispatch($organizationId, (int) $record->id)->afterCommit();
            } catch (Throwable) {
                $restored = KycCustomerImport::where('organization_id', $organizationId)
                    ->whereKey($record->id)->where('status', 'queued')
                    ->where('confirmed_by', $actorId)
                    ->update([
                        'status' => 'ready',
                        'confirmed_by' => null,
                        'confirmed_at' => null,
                        'processing_error' => null,
                    ]);
                if ($restored) {
                    ComplianceGovernanceAuditLog::create([
                    'organization_id' => $organizationId,
                    'subject_type' => 'customer_import',
                    'subject_id' => $record->id,
                    'user_id' => $actorId,
                    'action' => 'customer_import_queue_dispatch_failed',
                    'metadata' => ['total_rows' => $record->total_rows],
                    'created_at' => now(),
                    ]);
                }
                return back()->withErrors(['import' => 'The import could not be queued. The validated file remains ready; check queue and database worker configuration, then try again.']);
            }

            return redirect()->route('kyc.customers.imports.show', $record->id)
                ->with('success', 'The import was queued. Its encrypted source will be processed by the background worker.');
        }

        try {
            $this->processor->process($organizationId, (int) $record->id, $actorId, $request->ip(), $request->userAgent());
        } catch (QueryException $exception) {
            return back()->withErrors(['import' => 'The database could not complete this import. No rows from this attempt were saved. Confirm database availability and retry.']);
        } catch (RuntimeException $exception) {
            return back()->withErrors(['import' => $exception->getMessage()]);
        }
        $fresh = $this->findImport($request, $record->id);
        return redirect()->route('kyc.customers.imports.show', $fresh->id)
            ->with('success', 'Import completed. ' . $fresh->imported_rows . ' customer record(s) were created and ' . $fresh->failed_rows . ' row(s) were skipped.');
    }

    public function retry(Request $request, int $import)
    {
        $record = $this->findImport($request, $import);
        $this->ensureActive($record);
        abort_unless($record->status === 'failed' && $record->storage_path, 404);
        $organizationId = $this->organizationId($request);

        DB::transaction(function () use ($organizationId, $record, $request): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $locked = KycCustomerImport::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($record->id);
            if ($locked->status !== 'failed' || !$locked->storage_path) {
                throw ValidationException::withMessages(['import' => 'This import is no longer available to retry.']);
            }
            $locked->update([
                'status' => 'queued',
                'confirmed_by' => $request->user()->id,
                'confirmed_at' => now(),
                'processing_started_at' => null,
                'processing_error' => null,
                'processed_rows' => 0,
                'imported_rows' => 0,
            ]);
            ComplianceGovernanceAuditLog::create([
                'organization_id' => $organizationId,
                'subject_type' => 'customer_import',
                'subject_id' => $locked->id,
                'user_id' => $request->user()->id,
                'action' => 'customer_import_retry_requested',
                'metadata' => ['total_rows' => $locked->total_rows],
                'created_at' => now(),
            ]);
        });

        try {
            ProcessKycCustomerImport::dispatch($organizationId, (int) $record->id)->afterCommit();
        } catch (Throwable) {
            KycCustomerImport::where('organization_id', $organizationId)
                ->whereKey($record->id)->where('status', 'queued')
                ->update([
                    'status' => 'failed',
                    'processing_error' => 'The retry could not be queued. Check queue and database worker configuration.',
                ]);
            return back()->withErrors(['import' => 'The import could not be requeued. Review the application queue and worker configuration.']);
        }

        return redirect()->route('kyc.customers.imports.show', $record->id)
            ->with('success', 'The import was queued again.');
    }

    public function correctionFile(Request $request, int $import)
    {
        $record = $this->findImport($request, $import);
        $this->ensureActive($record);
        abort_unless(in_array($record->status, ['ready', 'completed'], true) && $record->failed_rows > 0, 404);
        abort_unless(
            (int) $record->created_by === (int) $request->user()->id
                || $this->permissions->allows((string) $request->attributes->get('organizationRole'), 'customers.identity.view'),
            403
        );
        if (!$record->storage_path || !$record->expires_at || $record->expires_at->isPast()) {
            $deleted = !$record->storage_path || Storage::disk('local')->delete($record->storage_path);
            if ($deleted) {
                $record->update(['storage_path' => null, 'expires_at' => null]);
                ComplianceGovernanceAuditLog::create([
                    'organization_id' => $record->organization_id,
                    'subject_type' => 'customer_import',
                    'subject_id' => $record->id,
                    'user_id' => null,
                    'action' => 'customer_import_correction_source_expired',
                    'metadata' => [],
                    'created_at' => now(),
                ]);
            }
            throw ValidationException::withMessages(['import' => 'The encrypted source has expired. Use the row and issue report with the original workbook to prepare a new import.']);
        }

        $parsed = $this->readFile($record);
        $failedLines = array_fill_keys(array_map(
            'intval',
            array_column($record->row_errors ?? [], 'line')
        ), true);
        $headers = $parsed['headers'];
        $failedRows = array_values(array_filter(
            $parsed['rows'],
            fn (array $row): bool => isset($failedLines[(int) $row['line']])
        ));
        abort_unless($failedRows !== [], 404);

        ComplianceGovernanceAuditLog::create([
            'organization_id' => $record->organization_id,
            'subject_type' => 'customer_import',
            'subject_id' => $record->id,
            'user_id' => $request->user()->id,
            'action' => 'customer_import_correction_rows_downloaded',
            'metadata' => ['row_count' => count($failedRows), 'file_type' => 'csv'],
            'created_at' => now(),
        ]);

        return response()->streamDownload(function () use ($headers, $failedRows): void {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(fn ($header) => $this->safeCsv((string) $header), $headers));
            foreach ($failedRows as $row) {
                $values = [];
                foreach ($headers as $header) $values[] = $this->safeCsv((string) ($row['values'][$header] ?? ''));
                fputcsv($out, $values);
            }
            fclose($out);
        }, 'smartmlro-import-' . $record->id . '-correction-rows.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function errors(Request $request, int $import)
    {
        $record = $this->findImport($request, $import);
        abort_unless(in_array($record->status, ['ready', 'completed'], true), 404);
        $filename = 'smartmlro-import-' . $record->id . '-errors.csv';
        return response()->streamDownload(function () use ($record): void {
            $out = fopen('php://output', 'w'); fputcsv($out, ['Row', 'Validation issue']);
            foreach ($record->row_errors ?? [] as $error) foreach ($error['messages'] ?? [] as $message) fputcsv($out, [$error['line'] ?? '', $this->safeCsv((string) $message)]);
            fclose($out);
        }, $filename, ['Content-Type'=>'text/csv; charset=UTF-8','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']);
    }

    public function cancel(Request $request, int $import)
    {
        $organizationId = $this->organizationId($request);
        $path = DB::transaction(function () use ($request, $organizationId, $import): ?string {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();
            $record = KycCustomerImport::where('organization_id', $organizationId)
                ->lockForUpdate()->findOrFail($import);
            abort_unless(in_array($record->status, ['staged', 'ready', 'queued'], true), 404);
            $record->update(['status' => 'cancelled', 'processing_error' => null]);
            ComplianceGovernanceAuditLog::create([
                'organization_id' => $organizationId,
                'subject_type' => 'customer_import',
                'subject_id' => $record->id,
                'user_id' => $request->user()->id,
                'action' => 'customer_import_cancelled',
                'metadata' => ['status' => 'cancelled'],
                'created_at' => now(),
            ]);
            return $record->storage_path;
        });
        $deleted = !$path || Storage::disk('local')->delete($path);
        KycCustomerImport::where('organization_id', $organizationId)->whereKey($import)
            ->update(['storage_path' => $deleted ? null : $path, 'expires_at' => $deleted ? null : now()->addDay()]);
        return redirect()->route('kyc.customers.imports.index')->with('success', 'Staged or queued import cancelled. Its encrypted source file was removed where possible.');
    }

    private function analyzeRows(array $rows, array $mapping, int $organizationId): array
    {
        $mappedRows = [];
        $references = [];
        foreach ($rows as $row) {
            $data = $this->mappedValues($row['values'], $mapping);
            $data['customer_type'] = strtolower(trim((string) ($data['customer_type'] ?? '')));
            foreach ($data as $key => $value) if (is_string($value)) $data[$key] = trim($value) === '' ? null : trim($value);
            $mappedRows[] = ['line'=>$row['line'],'data'=>$data];
            if (!empty($data['customer_reference'])) $references[] = mb_strtolower($data['customer_reference']);
        }
        $referenceCounts = array_count_values($references);
        $duplicatesInFile = array_keys(array_filter($referenceCounts, fn (int $count): bool => $count > 1));
        $existing = [];
        if ($references !== []) {
            $existing = DB::table('kyc_customers')->where('organization_id', $organizationId)
                ->whereIn(DB::raw('LOWER(customer_reference)'), array_values(array_unique($references)))
                ->pluck('customer_reference')->map(fn ($ref) => mb_strtolower((string) $ref))->all();
        }
        $existing = array_fill_keys($existing, true); $duplicatesInFile = array_fill_keys($duplicatesInFile, true);
        $errors = []; $preview = [];
        foreach ($mappedRows as $entry) {
            $data = $entry['data'];
            if ($data['customer_type'] === 'individual') { $data['incorporation_date'] = null; $data['country_of_incorporation'] = null; }
            if ($data['customer_type'] === 'corporate') { $data['date_of_birth'] = null; $data['nationality'] = null; $data['given_name'] = null; $data['middle_name'] = null; $data['family_name'] = null; }
            $validator = Validator::make($data, [
                'customer_reference'=>['nullable','string','max:30'],
                'customer_type'=>['required',Rule::in(['individual','corporate'])],
                'legal_name'=>['required','string','max:255'], 'trading_name'=>['nullable','string','max:255'],
                'given_name'=>['nullable','string','max:255'], 'middle_name'=>['nullable','string','max:255'], 'family_name'=>['nullable','string','max:255'],
                'date_of_birth'=>['nullable','date','before:today'], 'incorporation_date'=>['nullable','date','before_or_equal:today'],
                'nationality'=>['nullable','string','max:100'], 'country_of_incorporation'=>['nullable','string','max:100'],
                'email'=>['nullable','email','max:255'], 'phone'=>['nullable','string','max:40'],
                'id_document_type'=>['nullable','string','max:50'], 'id_number'=>['nullable','string','max:255'],
                'id_expiry_date'=>['nullable','date'],
            ]);
            $messages = array_values(array_merge(...array_values($validator->errors()->messages() ?: [[]])));
            $reference = mb_strtolower((string) ($data['customer_reference'] ?? ''));
            if ($reference !== '' && isset($duplicatesInFile[$reference])) $messages[] = 'Customer reference is duplicated within this file.';
            if ($reference !== '' && isset($existing[$reference])) $messages[] = 'Customer reference already exists in this organization.';
            if ($messages !== []) $errors[] = ['line'=>$entry['line'],'messages'=>array_values(array_unique($messages))];
            if (count($preview) < 8) $preview[] = ['line'=>$entry['line'],'legal_name'=>$data['legal_name'] ?? '', 'customer_type'=>$data['customer_type'] ?? '', 'customer_reference'=>$data['customer_reference'] ?? '', 'valid'=>$messages === []];
        }
        return ['errors'=>$errors,'failed_count'=>count($errors),'preview'=>$preview];
    }

    private function mappedValues(array $row, array $mapping): array
    {
        $data = [];
        foreach (self::FIELDS as $field => $_label) {
            $header = $mapping[$field] ?? null;
            if (is_string($header) && $header !== '') $data[$field] = $row[$header] ?? null;
        }
        return $data;
    }

    private function suggestMapping(array $headers): array
    {
        $aliases = [];
        foreach (array_keys(self::FIELDS) as $field) $aliases[mb_strtolower(str_replace('_', '', $field))] = $field;
        $map = [];
        foreach ($headers as $header) {
            $normalized = preg_replace('/[^a-z0-9]/i', '', mb_strtolower($header));
            if (isset($aliases[$normalized])) $map[$aliases[$normalized]] = $header;
        }
        return $map;
    }

    private function readFile(KycCustomerImport $import): array
    {
        if (!$import->storage_path || !Storage::disk('local')->exists($import->storage_path)) throw ValidationException::withMessages(['import' => 'The staged import file is no longer available. Upload it again.']);
        $encrypted = Storage::disk('local')->get($import->storage_path);
        try { $contents = Crypt::decryptString($encrypted); }
        catch (\Throwable) { throw ValidationException::withMessages(['import' => 'The staged import file could not be decrypted. Check the application encryption key before retrying.']); }
        try { return $this->parser->parse($contents, $import->file_type); }
        catch (RuntimeException $exception) { throw ValidationException::withMessages(['import' => $exception->getMessage()]); }
    }

    private function findImport(Request $request, int $id): KycCustomerImport
    {
        return KycCustomerImport::where('organization_id', $this->organizationId($request))->findOrFail($id);
    }

    private function organizationId(Request $request): int
    {
        return (int) $request->attributes->get('currentOrganization')->id;
    }

    private function ensureActive(KycCustomerImport $record): void
    {
        if ($record->expires_at && $record->expires_at->isPast()
            && in_array($record->status, ['staged', 'ready', 'queued', 'failed'], true)) {
            $deleted = !$record->storage_path || Storage::disk('local')->delete($record->storage_path);
            $record->update(['status'=>'expired','storage_path'=>$deleted ? null : $record->storage_path,'expires_at'=>$deleted ? null : now()->addDay()]);
            throw ValidationException::withMessages(['import' => 'The encrypted import source expired and was removed. Upload the file again to continue.']);
        }
    }

    private function safeCsv(string $value): string
    {
        return preg_match('/^[\s=+@\-]/u', $value) ? "'" . $value : $value;
    }
}
