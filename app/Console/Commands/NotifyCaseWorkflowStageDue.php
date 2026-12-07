<?php

namespace App\Console\Commands;

use App\Services\OrganizationPermissionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyCaseWorkflowStageDue extends Command
{
    protected $signature = 'smartmlro:notify-case-workflow-stages';
    protected $description = 'Create tenant-scoped in-app reminders for assigned overdue case review stages';

    public function handle(OrganizationPermissionService $permissions): int
    {
        $created = 0;
        $now = now();

        DB::table('compliance_case_workflow_stages as stages')
            ->join('compliance_cases as cases', function ($join): void {
                $join->on('cases.id', '=', 'stages.case_id')->on('cases.organization_id', '=', 'stages.organization_id');
            })
            ->where('stages.status', 'current')
            ->whereNotNull('stages.due_at')->where('stages.due_at', '<=', $now)
            ->whereNotNull('stages.assigned_to')
            ->whereIn('cases.status', ['open', 'investigating'])
            ->orderBy('stages.id')
            ->select(['stages.id', 'stages.organization_id', 'stages.case_id'])
            ->chunkById(200, function ($stages) use (&$created, $now, $permissions): void {
                foreach ($stages as $stage) {
                    $created += DB::transaction(function () use ($stage, $now, $permissions): int {
                        DB::table('organizations')->where('id', $stage->organization_id)->lockForUpdate()->first();
                        $lockedStage = DB::table('compliance_case_workflow_stages')
                            ->where('organization_id', $stage->organization_id)->where('case_id', $stage->case_id)
                            ->where('id', $stage->id)->where('status', 'current')->whereNotNull('assigned_to')
                            ->whereNotNull('due_at')->where('due_at', '<=', $now)->lockForUpdate()
                            ->first(['assigned_to']);
                        if (!$lockedStage) return 0;

                        $case = DB::table('compliance_cases')->where('organization_id', $stage->organization_id)
                            ->where('id', $stage->case_id)->whereIn('status', ['open', 'investigating'])
                            ->lockForUpdate()->first(['id']);
                        if (!$case) return 0;

                        $member = DB::table('organization_user')->where('organization_id', $stage->organization_id)
                            ->where('user_id', $lockedStage->assigned_to)->where('status', 'active')->first(['role']);
                        if (!$member
                            || !$permissions->allowsInOrganization($member->role, 'cases.investigate', (int) $stage->organization_id)
                            || !$permissions->allowsInOrganization($member->role, 'cases.view', (int) $stage->organization_id)) {
                            return 0;
                        }

                        return DB::table('case_workflow_stage_alerts')->insertOrIgnore([
                            'organization_id' => $stage->organization_id,
                            'case_id' => $stage->case_id,
                            'stage_id' => $stage->id,
                            'recipient_id' => $lockedStage->assigned_to,
                            'read_at' => null,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }, 3);
                }
            }, 'stages.id', 'id');

        $this->info("Created {$created} new in-app review-stage reminder(s).");

        return self::SUCCESS;
    }
}
