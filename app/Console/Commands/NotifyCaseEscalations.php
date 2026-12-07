<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyCaseEscalations extends Command
{
    protected $signature = 'smartmlro:notify-case-escalations';
    protected $description = 'Create tenant-scoped in-app alerts for overdue case escalations';

    public function handle(): int
    {
        $notified = 0;
        $now = now();

        DB::table('compliance_cases')
            ->select(['id', 'organization_id'])
            ->whereNotIn('status', ['closed'])
            ->whereNotNull('escalation_due_at')
            ->where('escalation_due_at', '<=', $now)
            ->orderBy('id')
            ->chunkById(200, function ($cases) use (&$notified, $now): void {
                foreach ($cases as $case) {
                    $notified += DB::transaction(function () use ($case, $now): int {
                        DB::table('organizations')->where('id', $case->organization_id)->lockForUpdate()->first();
                        $lockedCase = DB::table('compliance_cases')
                            ->where('organization_id', $case->organization_id)
                            ->where('id', $case->id)
                            ->whereNotIn('status', ['closed'])
                            ->whereNotNull('escalation_due_at')
                            ->where('escalation_due_at', '<=', $now)
                            ->lockForUpdate()->first(['status', 'escalation_due_at']);
                        if (!$lockedCase) {
                            return 0;
                        }

                        $mlroIds = DB::table('organization_user')
                            ->where('organization_id', $case->organization_id)
                            ->where('status', 'active')
                            ->where('role', 'mlro')
                            ->pluck('user_id');
                        $created = 0;
                        foreach ($mlroIds as $userId) {
                            $created += DB::table('case_escalation_alerts')->insertOrIgnore([
                                'organization_id' => $case->organization_id,
                                'case_id' => $case->id,
                                'recipient_id' => $userId,
                                'read_at' => null,
                                'created_at' => $now,
                                'updated_at' => $now,
                            ]);
                        }

                        return $created;
                    }, 3);
                }
            }, 'id');

        $this->info("Created {$notified} new in-app case escalation alert(s).");

        return self::SUCCESS;
    }
}
