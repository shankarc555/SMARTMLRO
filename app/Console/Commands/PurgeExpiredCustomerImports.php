<?php

namespace App\Console\Commands;

use App\Models\ComplianceGovernanceAuditLog;
use App\Models\KycCustomerImport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeExpiredCustomerImports extends Command
{
    protected $signature = 'smartmlro:purge-customer-imports';
    protected $description = 'Remove expired encrypted customer import source files';

    public function handle(): int
    {
        $records = KycCustomerImport::whereNotNull('storage_path')
            ->whereNotNull('expires_at')->where('expires_at', '<=', now())
            ->orderBy('id')->limit(500)->get();
        $removed = 0;
        foreach ($records as $record) {
            $path = $record->storage_path;
            $deleted = !Storage::disk('local')->exists($path) || Storage::disk('local')->delete($path);
            if (!$deleted) continue;
            $wasActive = in_array($record->status, ['staged','ready','queued','failed'], true);
            $wasCorrectionSource = $record->status === 'completed' && $record->failed_rows > 0;
            $record->update([
                'status' => $wasActive ? 'expired' : $record->status,
                'storage_path' => null, 'expires_at' => null,
            ]);
            if ($wasActive || $wasCorrectionSource) {
                ComplianceGovernanceAuditLog::create([
                    'organization_id' => $record->organization_id, 'subject_type' => 'customer_import',
                    'subject_id' => $record->id, 'user_id' => null,
                    'action' => $wasActive ? 'customer_import_file_expired' : 'customer_import_correction_source_expired',
                    'metadata' => $wasActive ? ['status' => 'expired'] : [], 'created_at' => now(),
                ]);
            }
            $removed++;
        }
        $this->info("Removed {$removed} expired customer import source file(s).");
        return self::SUCCESS;
    }
}
