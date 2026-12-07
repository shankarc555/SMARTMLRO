<?php

namespace App\Services;

use App\Models\OrganizationCaseWorkflowRule;
use App\Models\ComplianceCase;
use App\Models\ComplianceCaseWorkflowStage;
use Illuminate\Support\Facades\DB;

final class CaseWorkflowDefaultsService
{
    public const CASE_TYPES = [
        'customer_due_diligence' => 'Customer due diligence',
        'source_of_funds' => 'Source of funds',
        'transaction_alert' => 'Transaction alert',
        'adverse_media' => 'Adverse media investigation',
        'ownership_review' => 'Ownership review',
        'screening_investigation' => 'Screening investigation',
        'other' => 'Other investigation',
    ];

    public function createCaseStages(ComplianceCase $case): void
    {
        $rule = OrganizationCaseWorkflowRule::where('organization_id', $case->organization_id)
            ->where('case_type', $case->case_type)->first();
        $stages = is_array($rule?->review_stages) ? array_values($rule->review_stages) : [];
        foreach ($stages as $index => $stage) {
            $assigneeId = isset($stage['assigned_to']) ? (int) $stage['assigned_to'] : null;
            if ($assigneeId) {
                $member = DB::table('organization_user')->where('organization_id', $case->organization_id)
                    ->where('user_id', $assigneeId)->where('status', 'active')->first(['role']);
                if (!$member || !(app(OrganizationPermissionService::class)->allowsInOrganization($member->role, 'cases.investigate', (int) $case->organization_id)
                    && app(OrganizationPermissionService::class)->allowsInOrganization($member->role, 'cases.view', (int) $case->organization_id))) $assigneeId = null;
            }
            $targetHours = isset($stage['target_hours']) && (int) $stage['target_hours'] > 0 ? (int) $stage['target_hours'] : null;
            ComplianceCaseWorkflowStage::create([
                'organization_id' => $case->organization_id,
                'case_id' => $case->id,
                'step_order' => $index + 1,
                'title' => (string) $stage['title'],
                'assigned_to' => $assigneeId,
                'target_hours' => $targetHours,
                'due_at' => $index === 0 && $targetHours ? now()->addHours($targetHours) : null,
                'status' => $index === 0 ? 'current' : 'pending',
            ]);
            if ($index === 0 && $assigneeId) $case->update(['assigned_to' => $assigneeId]);
        }
    }

    public function resolve(int $organizationId, string $caseType): array
    {
        $rule = OrganizationCaseWorkflowRule::where('organization_id', $organizationId)
            ->where('case_type', $caseType)
            ->first();

        $assigneeId = null;
        if ($rule?->default_assignee_id) {
            $member = DB::table('organization_user')
                ->where('organization_id', $organizationId)
                ->where('user_id', $rule->default_assignee_id)
                ->where('status', 'active')
                ->first(['user_id', 'role']);
            if ($member && app(OrganizationPermissionService::class)->allowsInOrganization($member->role, 'cases.investigate', $organizationId)
                && app(OrganizationPermissionService::class)->allowsInOrganization($member->role, 'cases.view', $organizationId)) {
                $assigneeId = (int) $member->user_id;
            }
        }

        $dueAt = $rule?->sla_hours ? now()->addHours((int) $rule->sla_hours) : null;

        return [
            'assigned_to' => $assigneeId,
            'due_at' => $dueAt,
            'escalation_due_at' => $dueAt && $rule?->escalation_after_hours
                ? $dueAt->copy()->addHours((int) $rule->escalation_after_hours)
                : null,
        ];
    }
}
