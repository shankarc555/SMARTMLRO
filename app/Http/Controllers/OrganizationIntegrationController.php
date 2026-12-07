<?php

namespace App\Http\Controllers;

use App\Models\ComplianceGovernanceAuditLog;
use App\Models\OrganizationProviderConsent;
use App\Services\IntegrationProviderCatalog;
use App\Services\OrganizationPermissionService;
use App\Services\OrganizationEntitlementService;
use App\Services\OrganizationProviderConsentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OrganizationIntegrationController extends Controller
{
    public function __construct(
        private IntegrationProviderCatalog $providers,
        private OrganizationProviderConsentService $consents,
        private OrganizationPermissionService $permissions,
        private OrganizationEntitlementService $entitlements,
    ) {}

    public function index(Request $request)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $screening = $this->providers->screening();
        $copilot = $this->providers->copilot();
        $screeningConsent = $this->consents->current($organizationId,$screening);
        $copilotConsent = $this->consents->current($organizationId,$copilot);
        $history = OrganizationProviderConsent::with(['approver','revoker'])
            ->where('organization_id',$organizationId)->latest('created_at')->get();
        $usageSince = now()->subDays(30);
        $screeningRuns = DB::table('screening_runs')
            ->where('organization_id',$organizationId)
            ->where('provider_key',$screening['key'])
            ->where('created_at','>=',$usageSince);
        $screeningUsage = [
            'runs' => (clone $screeningRuns)->count(),
            'completed' => (clone $screeningRuns)->where('status','completed')->count(),
            'failed' => (clone $screeningRuns)->where('status','failed')->count(),
            'candidates' => DB::table('screening_matches')
                ->join('screening_runs','screening_runs.id','=','screening_matches.screening_run_id')
                ->where('screening_matches.organization_id',$organizationId)
                ->where('screening_runs.organization_id',$organizationId)
                ->where('screening_runs.provider_key',$screening['key'])
                ->where('screening_runs.created_at','>=',$usageSince)
                ->count(),
            'failures' => (clone $screeningRuns)->where('status','failed')
                ->select('failure_code', DB::raw('COUNT(*) as total'))
                ->groupBy('failure_code')->orderByDesc('total')->limit(5)->get(),
        ];
        $copilotUsage = DB::table('compliance_case_copilot_drafts')
            ->where('organization_id',$organizationId)
            ->where('provider_key',$copilot['key'])
            ->where('created_at','>=',$usageSince)
            ->selectRaw('COUNT(*) as generated, SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as reviewed', ['adopted', 'dismissed'])
            ->first();
        $role = (string) $request->attributes->get('organizationRole');
        $canApprove = $this->permissions->allows($role,'integrations.approve');

        return view('workspace.integrations',[
            'screening'=>$screening,'copilot'=>$copilot,
            'screeningConsent'=>$screeningConsent,'copilotConsent'=>$copilotConsent,
            'screeningAppGate'=>(bool) config('screening.external_data_approved'),
            'copilotAppGate'=>(bool) config('ai_copilot.external_data_approved'),
            'screeningCanApprove'=>$canApprove && $this->entitlements->allows($organizationId,'screening'),
            'screeningApprovalRoleAllowed'=>$canApprove,
            'screeningEntitled'=>$this->entitlements->allows($organizationId,'screening'),
            'copilotCanApprove'=>$canApprove && $this->entitlements->allows($organizationId,'case_management'),
            'copilotApprovalRoleAllowed'=>$canApprove,
            'copilotEntitled'=>$this->entitlements->allows($organizationId,'case_management'),
            'canRevoke'=>$this->permissions->allows($role,'integrations.revoke'),
            'history'=>$history,
            'usageSince'=>$usageSince,
            'screeningUsage'=>$screeningUsage,
            'copilotUsage'=>$copilotUsage,
        ]);
    }

    public function approve(Request $request, string $service)
    {
        abort_unless(in_array($service,['screening','ai_copilot'],true),404);
        $validated = $request->validate([
            'terms_reference'=>['required','string','max:255'],
            'terms_version'=>['required','string','max:120'],
            'confirm'=>['required','accepted'],
        ]);
        $provider = $service === 'screening' ? $this->providers->screening() : $this->providers->copilot();
        if (empty($provider['configured']) || empty($provider['external'])) {
            throw ValidationException::withMessages(['provider'=>'Consent can be recorded only for a registered external provider adapter.']);
        }
        if (empty($provider['ready'])) {
            throw ValidationException::withMessages(['provider'=>'Complete the provider setup before recording organization consent.']);
        }

        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        DB::transaction(function () use ($request,$organizationId,$service,$provider,$validated): void {
            DB::table('organizations')->where('id',$organizationId)->lockForUpdate()->first();
            $active=OrganizationProviderConsent::where('organization_id',$organizationId)
                ->where('service',$service)->whereNull('revoked_at')->lockForUpdate()->get();
            foreach($active as $old){
                $old->update(['revoked_by'=>$request->user()->id,'revoked_at'=>now()]);
                $this->audit($request,$organizationId,$old,'provider_consent_replaced');
            }
            $consent=OrganizationProviderConsent::create([
                'organization_id'=>$organizationId,'service'=>$service,
                'provider_key'=>$provider['key'],'provider_version'=>$provider['version'],
                'scope_hash'=>$this->consents->scopeHash($provider),'scope_statement'=>$provider['scope'],
                'terms_reference'=>$validated['terms_reference'],'terms_version'=>$validated['terms_version'],
                'approved_by'=>$request->user()->id,'approved_at'=>now(),
            ]);
            $this->audit($request,$organizationId,$consent,'provider_consent_approved');
        });
        return back()->with('success','Organization consent recorded for the displayed provider version and scope. The application-wide transfer gate must also be enabled before external data can be sent.');
    }

    public function revoke(Request $request, string $service)
    {
        abort_unless(in_array($service,['screening','ai_copilot'],true),404);
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        DB::transaction(function () use ($request,$organizationId,$service): void {
            DB::table('organizations')->where('id',$organizationId)->lockForUpdate()->first();
            $active=OrganizationProviderConsent::where('organization_id',$organizationId)
                ->where('service',$service)->whereNull('revoked_at')->lockForUpdate()->get();
            foreach($active as $consent){
                $consent->update(['revoked_by'=>$request->user()->id,'revoked_at'=>now()]);
                $this->audit($request,$organizationId,$consent,'provider_consent_revoked');
            }
        });
        return back()->with('success','Organization provider consent revoked. External processing is blocked for this service.');
    }

    private function audit(Request $request,int $organizationId,OrganizationProviderConsent $consent,string $action):void
    {
        ComplianceGovernanceAuditLog::create([
            'organization_id'=>$organizationId,'subject_type'=>'provider_consent','subject_id'=>$consent->id,
            'user_id'=>$request->user()->id,'action'=>$action,
            'metadata'=>['service'=>$consent->service,'provider_key'=>$consent->provider_key,'provider_version'=>$consent->provider_version,'scope_hash'=>$consent->scope_hash],
        ]);
    }
}
