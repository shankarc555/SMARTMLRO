<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CaseWorkflowStageAlertController extends Controller
{
    public function index(Request $request)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $alerts = DB::table('case_workflow_stage_alerts as alerts')
            ->join('compliance_cases as cases', function ($join): void {
                $join->on('cases.id', '=', 'alerts.case_id')->on('cases.organization_id', '=', 'alerts.organization_id');
            })
            ->join('compliance_case_workflow_stages as stages', function ($join): void {
                $join->on('stages.id', '=', 'alerts.stage_id')
                    ->on('stages.organization_id', '=', 'alerts.organization_id')
                    ->on('stages.case_id', '=', 'alerts.case_id');
            })
            ->where('alerts.organization_id', $organizationId)
            ->where('alerts.recipient_id', $request->user()->id)
            ->orderByRaw('(alerts.read_at IS NULL) DESC')->orderByDesc('alerts.created_at')
            ->select(['alerts.id','alerts.case_id','alerts.read_at','alerts.created_at','stages.title as stage_title','stages.due_at as stage_due_at','cases.case_reference','cases.status as case_status'])
            ->paginate(25)->withQueryString();
        $unreadCount = DB::table('case_workflow_stage_alerts')->where('organization_id', $organizationId)
            ->where('recipient_id', $request->user()->id)->whereNull('read_at')->count();

        return view('cases.workflow-alerts', compact('alerts', 'unreadCount'));
    }

    public function markRead(Request $request, int $alert)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $scope = DB::table('case_workflow_stage_alerts')->where('organization_id', $organizationId)
            ->where('recipient_id', $request->user()->id)->where('id', $alert);
        $updated = (clone $scope)->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]);
        abort_unless($updated === 1 || $scope->exists(), 404);

        return back()->with('success', 'Review-stage reminder marked as read.');
    }

    public function markAllRead(Request $request)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        DB::table('case_workflow_stage_alerts')->where('organization_id', $organizationId)
            ->where('recipient_id', $request->user()->id)->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'All review-stage reminders marked as read.');
    }
}
