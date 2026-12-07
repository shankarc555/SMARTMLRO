<?php

namespace App\Console\Commands;

use App\Models\ComplianceGovernanceAuditLog;
use App\Models\KycCustomerDraft;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PurgeExpiredCustomerDrafts extends Command
{
    protected $signature = 'smartmlro:purge-customer-drafts';
    protected $description = 'Permanently remove expired encrypted customer onboarding drafts';

    public function handle(): int
    {
        $drafts = KycCustomerDraft::where('expires_at', '<=', now())
            ->orderBy('id')
            ->limit(500)
            ->get(['id', 'organization_id']);
        $removed = 0;

        foreach ($drafts as $draft) {
            DB::transaction(function () use ($draft, &$removed): void {
                $record = KycCustomerDraft::where('organization_id', $draft->organization_id)
                    ->lockForUpdate()
                    ->find($draft->id);
                if (!$record || $record->expires_at->isFuture()) return;

                $record->delete();
                ComplianceGovernanceAuditLog::create([
                    'organization_id' => $draft->organization_id,
                    'subject_type' => 'customer_onboarding_draft',
                    'subject_id' => $draft->id,
                    'user_id' => null,
                    'action' => 'customer_onboarding_draft_expired',
                    'metadata' => [],
                    'created_at' => now(),
                ]);
                $removed++;
            });
        }

        $this->info("Removed {$removed} expired customer onboarding draft(s).");
        return self::SUCCESS;
    }
}
