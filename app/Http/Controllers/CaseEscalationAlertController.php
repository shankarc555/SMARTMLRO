<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CaseEscalationAlertController extends Controller
{
    public function index(Request $request)
    {
        abort_unless((string) $request->attributes->get('organizationRole') === 'mlro', 403);
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $alerts = DB::table('case_escalation_alerts as alerts')
            ->join('compliance_cases as cases', function ($join): void {
                $join->on('cases.id', '=', 'alerts.case_id')
                    ->on('cases.organization_id', '=', 'alerts.organization_id');
            })
            ->where('alerts.organization_id', $organizationId)
            ->where('alerts.recipient_id', $request->user()->id)
            ->orderByRaw('(alerts.read_at IS NULL) DESC')
            ->orderByDesc('alerts.created_at')
            ->select([
                'alerts.id', 'alerts.case_id', 'alerts.read_at', 'alerts.created_at',
                'cases.case_reference', 'cases.status as case_status', 'cases.escalation_due_at',
            ])
            ->paginate(25)->withQueryString();
        $unreadCount = DB::table('case_escalation_alerts')
            ->where('organization_id', $organizationId)
            ->where('recipient_id', $request->user()->id)
            ->whereNull('read_at')
            ->count();

        return view('cases.alerts', compact('alerts', 'unreadCount'));
    }

    public function markRead(Request $request, int $alert)
    {
        abort_unless((string) $request->attributes->get('organizationRole') === 'mlro', 403);
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $updated = DB::table('case_escalation_alerts')
            ->where('organization_id', $organizationId)
            ->where('recipient_id', $request->user()->id)
            ->where('id', $alert)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        abort_unless($updated === 1 || DB::table('case_escalation_alerts')
            ->where('organization_id', $organizationId)
            ->where('recipient_id', $request->user()->id)
            ->where('id', $alert)->exists(), 404);

        return back()->with('success', 'Alert marked as read.');
    }

    public function markAllRead(Request $request)
    {
        abort_unless((string) $request->attributes->get('organizationRole') === 'mlro', 403);
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        DB::table('case_escalation_alerts')
            ->where('organization_id', $organizationId)
            ->where('recipient_id', $request->user()->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);

        return back()->with('success', 'All case escalation alerts marked as read.');
    }
}
