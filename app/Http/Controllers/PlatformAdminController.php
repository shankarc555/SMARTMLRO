<?php

namespace App\Http\Controllers;

use App\Models\Organization;
use App\Models\OrganizationSubscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformAdminController extends Controller
{
    public function index()
    {
        $organizations=Organization::with('subscription')
            ->withCount(['users as active_seat_count'=>fn($query)=>$query->where('organization_user.status','active')])
            ->orderBy('name')->paginate(30);
        $featureOptions=['kyc'=>'KYC customer registry','kyc_documents'=>'KYC document lifecycle','ownership'=>'Ownership and UBO','risk_edd'=>'Risk assessment and EDD','screening'=>'Sanctions, PEP and adverse media screening','case_management'=>'Investigation cases and MLRO decisions','governance'=>'Policies, obligations and regulatory reports','reports'=>'Management and audit exports'];
        $auditEvents = DB::table('platform_audit_logs')
            ->leftJoin('organizations', 'organizations.id', '=', 'platform_audit_logs.organization_id')
            ->leftJoin('users', 'users.id', '=', 'platform_audit_logs.user_id')
            ->select(
                'platform_audit_logs.action',
                'platform_audit_logs.metadata',
                'platform_audit_logs.created_at',
                'organizations.name as organization_name',
                'users.name as actor_name'
            )
            ->orderByDesc('platform_audit_logs.id')
            ->limit(50)
            ->get()
            ->map(function ($event) {
                $event->metadata = json_decode((string) $event->metadata, true) ?: [];
                return $event;
            });

        return view('platform.organizations',compact('organizations','featureOptions','auditEvents'));
    }

    public function update(Request $request,int $organization)
    {
        $data=$request->validate([
            'status'=>['required',Rule::in(['active','suspended'])],
            'legal_name'=>['nullable','string','max:255'],'country_code'=>['required','string','size:2'],
            'regulatory_framework'=>['nullable','string','max:120'],'entity_type'=>['nullable','string','max:80'],
            'plan_code'=>['required','string','max:80'],'subscription_status'=>['required',Rule::in(['trialing','active','past_due','suspended','cancelled'])],
            'features'=>['sometimes','array'],'features.*'=>['string',Rule::in(['kyc','kyc_documents','ownership','risk_edd','screening','case_management','governance','reports'])],
            'seat_limit'=>['nullable','integer','min:1','max:100000'],
            'period_starts_at'=>['nullable','date'],'period_ends_at'=>['required_if:subscription_status,trialing','nullable','date','after_or_equal:period_starts_at'],
            'past_due_grace_days'=>['nullable','integer','min:0','max:365'],
            'billing_customer_reference'=>['nullable','string','max:180'],'admin_notes'=>['nullable','string','max:5000'],
        ]);
        $data['features']=array_values(array_unique($data['features']??[]));
        if (array_intersect($data['features'], ['kyc_documents','ownership','risk_edd','screening','case_management']) !== []
            && !in_array('kyc', $data['features'], true)) {
            throw ValidationException::withMessages([
                'features' => 'KYC customer registry access must be enabled with documents, ownership, risk, screening, or case management.',
            ]);
        }
        DB::transaction(function()use($request,$organization,$data):void{
            $org=Organization::whereKey($organization)->lockForUpdate()->firstOrFail();
            $subscription=OrganizationSubscription::where('organization_id',$org->id)->lockForUpdate()->first();
            if (($data['seat_limit'] ?? null) !== null) {
                $activeSeats = $org->users()->wherePivot('status','active')->count();
                $reservedInvitations = DB::table('organization_invitations')
                    ->where('organization_id',$org->id)
                    ->whereNull('accepted_at')->whereNull('revoked_at')
                    ->where('expires_at','>',now())->count();
                if ($activeSeats + $reservedInvitations > (int) $data['seat_limit']) {
                    throw ValidationException::withMessages([
                        'seat_limit' => 'The new seat limit cannot be lower than the current active memberships and unexpired invitations.',
                    ]);
                }
            }
            $before=[
                'organization'=>[
                    'status'=>$org->status,
                    'legal_name'=>$org->legal_name,
                    'country_code'=>$org->country_code,
                    'regulatory_framework'=>$org->regulatory_framework,
                    'entity_type'=>$org->entity_type,
                ],
                'subscription'=>[
                    'status'=>$subscription?->status,
                    'plan_code'=>$subscription?->plan_code,
                    'features'=>$subscription?->features,
                    'seat_limit'=>$subscription?->seat_limit,
                    'period_starts_at'=>$subscription?->period_starts_at?->toDateString(),
                    'period_ends_at'=>$subscription?->period_ends_at?->toDateString(),
                    'past_due_grace_days'=>$subscription?->past_due_grace_days,
                ],
            ];
            $org->update(['status'=>$data['status'],'legal_name'=>$data['legal_name']??null,'country_code'=>strtoupper($data['country_code']),'regulatory_framework'=>$data['regulatory_framework']??null,'entity_type'=>$data['entity_type']??null]);
            $subscription=OrganizationSubscription::updateOrCreate(['organization_id'=>$org->id],[
                'plan_code'=>$data['plan_code'],'status'=>$data['subscription_status'],'seat_limit'=>$data['seat_limit']??null,'features'=>array_values(array_unique($data['features']??[])),
                'period_starts_at'=>$data['period_starts_at']??null,'period_ends_at'=>$data['period_ends_at']??null,
                'past_due_grace_days'=>$data['past_due_grace_days']??null,
                'billing_customer_reference'=>$data['billing_customer_reference']??null,'admin_notes'=>$data['admin_notes']??null,
                'updated_by'=>$request->user()->id,
            ]);
            DB::table('platform_audit_logs')->insert(['organization_id'=>$org->id,'user_id'=>$request->user()->id,'action'=>'tenant_and_subscription_updated','metadata'=>json_encode([
                'before'=>$before,
                'after'=>[
                    'organization'=>[
                        'status'=>$org->status,
                        'legal_name'=>$org->legal_name,
                        'country_code'=>$org->country_code,
                        'regulatory_framework'=>$org->regulatory_framework,
                        'entity_type'=>$org->entity_type,
                    ],
                    'subscription'=>[
                        'status'=>$subscription->status,
                        'plan_code'=>$subscription->plan_code,
                        'features'=>$subscription->features,
                        'seat_limit'=>$subscription->seat_limit,
                        'period_starts_at'=>$subscription->period_starts_at?->toDateString(),
                        'period_ends_at'=>$subscription->period_ends_at?->toDateString(),
                        'past_due_grace_days'=>$subscription->past_due_grace_days,
                    ],
                ],
            ]),'created_at'=>now()]);
        });
        return back()->with('success','Tenant settings and subscription record updated. No payment was collected or processed.');
    }

    public function tenantSubscription(Request $request)
    {
        $org=$request->attributes->get('currentOrganization');
        $subscription=OrganizationSubscription::where('organization_id',$org->id)->first();
        $activeMembers = $org->users()->wherePivot('status', 'active')->count();
        $reservedInvitations = DB::table('organization_invitations')
            ->where('organization_id', $org->id)
            ->whereNull('accepted_at')->whereNull('revoked_at')
            ->where('expires_at', '>', now())->count();
        $seatsUsed = $activeMembers + $reservedInvitations;
        $seatLimit = $subscription?->seat_limit;
        $seatsRemaining = $seatLimit === null ? null : max(0, (int) $seatLimit - $seatsUsed);
        $seatUtilization = $seatLimit === null || (int) $seatLimit === 0
            ? null
            : min(100, (int) round(($seatsUsed / (int) $seatLimit) * 100));
        $moduleLabels = [
            'kyc' => 'Customer due diligence',
            'kyc_documents' => 'KYC document management',
            'ownership' => 'Ownership and UBO',
            'risk_edd' => 'Risk assessment and EDD',
            'screening' => 'Screening',
            'case_management' => 'Investigation cases',
            'governance' => 'Governance',
            'reports' => 'Reports and analytics',
        ];
        $entitlements = app(\App\Services\OrganizationEntitlementService::class);
        $modules = collect($moduleLabels)->map(fn (string $label, string $code): array => [
            'code' => $code,
            'label' => $label,
            'configured' => in_array($code, $subscription?->features ?? [], true),
            'available' => $entitlements->allows((int) $org->id, $code),
        ])->values();
        return view('workspace.subscription', compact(
            'org', 'subscription', 'activeMembers', 'reservedInvitations',
            'seatsUsed', 'seatsRemaining', 'seatUtilization', 'modules'
        ));
    }
}
