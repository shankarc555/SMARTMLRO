<?php

namespace App\Http\Controllers;

use App\Models\ComplianceGovernanceAuditLog;
use App\Models\ComplianceObligation;
use App\Models\CompliancePolicy;
use App\Models\ComplianceReportTemplate;
use App\Models\RegulatoryFiling;
use App\Services\OrganizationPermissionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;

class ComplianceGovernanceController extends Controller
{
    public function __construct(private OrganizationPermissionService $permissions)
    {
    }

    public function index(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $organizationId = $this->organizationId($request);
        $primaryRegulator = data_get($organization->settings, 'primary_regulator', '');
        $role=(string)$request->attributes->get('organizationRole');
        $canViewSensitiveReportData=$this->permissions->allows($role,'governance.sensitive_reports.view');
        $obligationFilters = $request->validate([
            'obligations_search' => ['nullable', 'string', 'max:120'],
            'obligations_status' => ['nullable', Rule::in(['not_started', 'in_progress', 'blocked', 'completed'])],
            'obligations_due' => ['nullable', Rule::in(['overdue', 'upcoming', 'unscheduled'])],
            'obligations_sort' => ['nullable', Rule::in(['due_asc', 'due_desc', 'title_asc', 'status_asc'])],
        ]);
        $obligationQuery = ComplianceObligation::with(['owner','completer','policy'])
            ->where('organization_id', $organizationId);
        if (!empty($obligationFilters['obligations_search'])) {
            $term = trim($obligationFilters['obligations_search']);
            $escaped = addcslashes($term, '%_\\');
            $obligationQuery->where(fn ($query) => $query
                ->where('title', 'like', '%' . $escaped . '%')
                ->orWhere('framework', 'like', '%' . $escaped . '%')
                ->orWhere('reference', 'like', '%' . $escaped . '%'));
        }
        if (!empty($obligationFilters['obligations_status'])) {
            $obligationQuery->where('status', $obligationFilters['obligations_status']);
        }
        if (($obligationFilters['obligations_due'] ?? null) === 'overdue') {
            $obligationQuery->whereNotNull('due_date')->whereDate('due_date', '<', today())->whereNotIn('status', ['completed']);
        } elseif (($obligationFilters['obligations_due'] ?? null) === 'upcoming') {
            $obligationQuery->whereBetween('due_date', [today()->toDateString(), today()->addDays(30)->toDateString()])->whereNotIn('status', ['completed']);
        } elseif (($obligationFilters['obligations_due'] ?? null) === 'unscheduled') {
            $obligationQuery->whereNull('due_date')->whereNotIn('status', ['completed']);
        }
        $obligationQuery = match ($obligationFilters['obligations_sort'] ?? 'due_asc') {
            'due_desc' => $obligationQuery->orderByRaw('due_date IS NULL, due_date DESC'),
            'title_asc' => $obligationQuery->orderBy('title')->orderBy('id'),
            'status_asc' => $obligationQuery->orderBy('status')->orderByRaw('due_date IS NULL, due_date'),
            default => $obligationQuery->orderByRaw('due_date IS NULL, due_date')->orderBy('id'),
        };
        $policyFilters = $request->validate([
            'policies_search' => ['nullable', 'string', 'max:120'],
            'policies_status' => ['nullable', Rule::in(['draft', 'active', 'retired'])],
            'policies_review' => ['nullable', Rule::in(['overdue', 'upcoming', 'unscheduled'])],
            'policies_sort' => ['nullable', Rule::in(['review_asc', 'review_desc', 'title_asc', 'status_asc'])],
        ]);
        $policyQuery = CompliancePolicy::with(['owner','approver'])->where('organization_id', $organizationId);
        if (!empty($policyFilters['policies_search'])) {
            $term = addcslashes(trim($policyFilters['policies_search']), '%_\\');
            $policyQuery->where(fn ($query) => $query->where('title', 'like', '%' . $term . '%')->orWhere('policy_type', 'like', '%' . $term . '%'));
        }
        if (!empty($policyFilters['policies_status'])) $policyQuery->where('status', $policyFilters['policies_status']);
        if (($policyFilters['policies_review'] ?? null) === 'overdue') {
            $policyQuery->whereNotNull('review_due_at')->whereDate('review_due_at', '<', today())->where('status', 'active');
        } elseif (($policyFilters['policies_review'] ?? null) === 'upcoming') {
            $policyQuery->whereBetween('review_due_at', [today()->toDateString(), today()->addDays(30)->toDateString()])->where('status', 'active');
        } elseif (($policyFilters['policies_review'] ?? null) === 'unscheduled') {
            $policyQuery->whereNull('review_due_at')->where('status', 'active');
        }
        $policyQuery = match ($policyFilters['policies_sort'] ?? 'review_asc') {
            'review_desc' => $policyQuery->orderByRaw('review_due_at IS NULL, review_due_at DESC')->orderBy('id'),
            'title_asc' => $policyQuery->orderBy('title')->orderBy('id'),
            'status_asc' => $policyQuery->orderBy('status')->orderByRaw('review_due_at IS NULL, review_due_at')->orderBy('id'),
            default => $policyQuery->orderByRaw('review_due_at IS NULL, review_due_at')->orderBy('id'),
        };

        $filingFilters = $request->validate([
            'filings_search' => ['nullable', 'string', 'max:120'],
            'filings_status' => ['nullable', Rule::in(['draft', 'pending_mlro', 'approved', 'filed'])],
            'filings_due' => ['nullable', Rule::in(['overdue', 'upcoming', 'unscheduled'])],
            'filings_sort' => ['nullable', Rule::in(['due_asc', 'due_desc', 'report_type_asc', 'status_asc'])],
        ]);
        $filingQuery = RegulatoryFiling::with(['preparer','approver','template'])->where('organization_id', $organizationId);
        if (!$canViewSensitiveReportData) {
            $filingQuery->select(['id','organization_id','report_template_id','template_version','report_template_snapshot','report_type','regulator','reporting_period','due_date','status','filing_notes','decision_notes','submission_reference','prepared_by','approved_by','approved_at','filed_at','created_at','updated_at']);
        }
        if (!empty($filingFilters['filings_search'])) {
            $term = addcslashes(trim($filingFilters['filings_search']), '%_\\');
            $filingQuery->where(fn ($query) => $query->where('report_type', 'like', '%' . $term . '%')->orWhere('regulator', 'like', '%' . $term . '%')->orWhere('reporting_period', 'like', '%' . $term . '%'));
        }
        if (!empty($filingFilters['filings_status'])) $filingQuery->where('status', $filingFilters['filings_status']);
        if (($filingFilters['filings_due'] ?? null) === 'overdue') {
            $filingQuery->whereNotNull('due_date')->whereDate('due_date', '<', today())->whereNotIn('status', ['filed']);
        } elseif (($filingFilters['filings_due'] ?? null) === 'upcoming') {
            $filingQuery->whereBetween('due_date', [today()->toDateString(), today()->addDays(30)->toDateString()])->whereNotIn('status', ['filed']);
        } elseif (($filingFilters['filings_due'] ?? null) === 'unscheduled') {
            $filingQuery->whereNull('due_date')->whereNotIn('status', ['filed']);
        }
        $filingQuery = match ($filingFilters['filings_sort'] ?? 'due_asc') {
            'due_desc' => $filingQuery->orderByRaw('due_date IS NULL, due_date DESC')->orderBy('id'),
            'report_type_asc' => $filingQuery->orderBy('report_type')->orderBy('id'),
            'status_asc' => $filingQuery->orderBy('status')->orderByRaw('due_date IS NULL, due_date')->orderBy('id'),
            default => $filingQuery->orderByRaw('due_date IS NULL, due_date')->orderBy('id'),
        };

        return view('governance.index', [
            'organization' => $organization,
            'primaryRegulator' => $primaryRegulator,
            'policies' => $policyQuery->paginate(10, ['*'], 'policies_page')->withQueryString(),
            'policyFilters' => $policyFilters,
            'obligations' => $obligationQuery->paginate(15, ['*'], 'obligations_page')->withQueryString(),
            'obligationFilters' => $obligationFilters,
            'activePolicies' => CompliancePolicy::where('organization_id',$organizationId)->where('status','active')->orderBy('title')->get(['id','title','version']),
            'reportTemplates' => ComplianceReportTemplate::with(['creator','approver'])->where('organization_id',$organizationId)->orderBy('title')->orderByDesc('version')->get(),
            'activeReportTemplates' => ComplianceReportTemplate::where('organization_id',$organizationId)->where('status','active')->orderBy('title')->orderByDesc('version')->get(),
            'canViewSensitiveReportData' => $canViewSensitiveReportData,
            'filings' => $filingQuery->paginate(10, ['*'], 'filings_page')->withQueryString(),
            'filingFilters' => $filingFilters,
            'activeMembers' => $request->attributes->get('currentOrganization')->users()->wherePivot('status','active')->orderBy('name')->get(['users.id','users.name']),
            'recentAudit' => ComplianceGovernanceAuditLog::with('user')->where('organization_id',$organizationId)->latest('created_at')->limit(30)->get(),
            'customerCount' => DB::table('kyc_customers')->where('organization_id',$organizationId)->whereNull('deleted_at')->count(),
            'openCaseCount' => DB::table('compliance_cases')->where('organization_id',$organizationId)->whereNotIn('status',['closed'])->count(),
            'overdueObligationCount' => ComplianceObligation::where('organization_id',$organizationId)->whereNotIn('status',['completed'])->whereDate('due_date','<',today())->count(),
        ]);
    }

    public function calendar(Request $request)
    {
        $organizationId = $this->organizationId($request);
        $filters = $request->validate([
            'month' => ['nullable', 'regex:/^(1[0-9]{3}|[2-9][0-9]{3})-(0[1-9]|1[0-2])$/'],
        ]);
        $month = Carbon::createFromFormat('!Y-m', $filters['month'] ?? now()->format('Y-m'));
        $monthStart = $month->copy()->startOfMonth();
        $monthEnd = $month->copy()->endOfMonth();
        $events = collect();

        foreach (DB::table('compliance_obligations as obligations')
            ->leftJoin('users as owners', 'owners.id', '=', 'obligations.owner_id')
            ->where('obligations.organization_id', $organizationId)
            ->whereNotIn('obligations.status', ['completed'])
            ->whereBetween('obligations.due_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('obligations.due_date')
            ->get(['obligations.due_date', 'obligations.title', 'obligations.status', 'owners.name as owner_name']) as $obligation) {
            $events->push([
                'date' => $obligation->due_date,
                'type' => 'Obligation',
                'title' => $obligation->title,
                'status' => str_replace('_', ' ', $obligation->status),
                'owner' => $obligation->owner_name ?? 'Unassigned',
                'anchor' => 'obligations',
            ]);
        }

        foreach (DB::table('compliance_policies as policies')
            ->leftJoin('users as owners', 'owners.id', '=', 'policies.owner_id')
            ->where('policies.organization_id', $organizationId)
            ->where('policies.status', 'active')
            ->whereBetween('policies.review_due_at', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('policies.review_due_at')
            ->get(['policies.review_due_at', 'policies.title', 'policies.version', 'owners.name as owner_name']) as $policy) {
            $events->push([
                'date' => $policy->review_due_at,
                'type' => 'Policy review',
                'title' => $policy->title . ' · v' . $policy->version,
                'status' => 'active',
                'owner' => $policy->owner_name ?? 'Unassigned',
                'anchor' => 'policies',
            ]);
        }

        foreach (DB::table('regulatory_filings as filings')
            ->leftJoin('users as preparers', 'preparers.id', '=', 'filings.prepared_by')
            ->where('filings.organization_id', $organizationId)
            ->whereNotNull('filings.due_date')
            ->whereBetween('filings.due_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->orderBy('filings.due_date')
            ->get(['filings.due_date', 'filings.report_type', 'filings.regulator', 'filings.status', 'preparers.name as preparer_name']) as $filing) {
            $events->push([
                'date' => $filing->due_date,
                'type' => 'Filing requirement',
                'title' => $filing->report_type . ($filing->regulator ? ' · ' . $filing->regulator : ''),
                'status' => str_replace('_', ' ', $filing->status),
                'owner' => $filing->preparer_name ?? 'Unassigned',
                'anchor' => 'filings',
            ]);
        }

        $eventsByDate = $events->sortBy(fn (array $event): string => $event['date'] . '|' . $event['type'] . '|' . mb_strtolower($event['title']))->groupBy('date');
        $gridStart = $monthStart->copy()->startOfWeek(Carbon::MONDAY);
        $gridEnd = $monthEnd->copy()->endOfWeek(Carbon::SUNDAY);
        $days = [];
        for ($cursor = $gridStart->copy(); $cursor->lte($gridEnd); $cursor->addDay()) {
            $date = $cursor->toDateString();
            $days[] = [
                'date' => $date,
                'number' => $cursor->day,
                'inMonth' => $cursor->month === $monthStart->month,
                'isToday' => $date === today()->toDateString(),
                'events' => $eventsByDate->get($date, collect()),
            ];
        }

        return view('governance.calendar', [
            'month' => $monthStart,
            'previousMonth' => $monthStart->copy()->subMonthNoOverflow()->format('Y-m'),
            'nextMonth' => $monthStart->copy()->addMonthNoOverflow()->format('Y-m'),
            'weeks' => array_chunk($days, 7),
            'events' => $events,
            'eventCount' => $events->count(),
        ]);
    }

    public function exportAuditReadiness(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $organizationId = (int) $organization->id;
        $filename = 'smartmlro-audit-readiness-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($organization, $organizationId): void {
            $output = fopen('php://output', 'w');
            $this->writeCsvRow($output, ['SmartMLRO Audit Readiness Export', $organization->name, now()->toIso8601String()]);
            $this->writeCsvRow($output, ['Record type','Record ID','Reference / title','Status / action','Category','Due / event date','Actor user ID']);

            $this->writeRows($output, 'policy', DB::table('compliance_policies')->where('organization_id',$organizationId)->orderBy('id'), fn($row)=>[$row->id,$row->title,$row->status,$row->policy_type,$row->review_due_at,$row->approved_by]);
            $this->writeRows($output, 'obligation', DB::table('compliance_obligations')->where('organization_id',$organizationId)->orderBy('id'), fn($row)=>[$row->id,$row->title,$row->status,'policy_id:'.($row->policy_id??''),$row->due_date,$row->completed_by]);
            $this->writeRows($output, 'regulatory_report', DB::table('regulatory_filings')->where('organization_id',$organizationId)->orderBy('id'), fn($row)=>[$row->id,$row->report_type,$row->status,$row->regulator,$row->due_date,$row->approved_by]);
            $this->writeRows($output, 'case', DB::table('compliance_cases')->where('organization_id',$organizationId)->orderBy('id'), fn($row)=>[$row->id,$row->case_reference,$row->status,$row->case_type . ' / ' . $row->priority,$row->created_at,$row->opened_by]);

            foreach (DB::table('kyc_customer_documents')->select('verification_status',DB::raw('COUNT(*) as total'))->where('organization_id',$organizationId)->whereNull('deleted_at')->groupBy('verification_status')->get() as $row) {
                $this->writeCsvRow($output,['kyc_document_status','',$row->total,$row->verification_status,'count','','']);
            }
            foreach (DB::table('kyc_risk_assessments')->select('status',DB::raw('COUNT(*) as total'))->where('organization_id',$organizationId)->groupBy('status')->get() as $row) {
                $this->writeCsvRow($output,['risk_assessment_status','',$row->total,$row->status,'count','','']);
            }
            DB::table('screening_runs')->where('organization_id',$organizationId)->orderBy('id')->chunk(500,function($runs)use($output):void{
                foreach($runs as $run){
                    $categories=json_decode((string)$run->categories,true);
                    $reference='provider='.$run->provider_key;
                    if($run->provider_version)$reference.=' version='.$run->provider_version;
                    if($run->provider_run_reference)$reference.=' request='.$run->provider_run_reference;
                    $status=$run->status.($run->failure_code?' / '.$run->failure_code:'');
                    $this->writeCsvRow($output,[
                        'screening_run',$run->id,$reference,$status,
                        is_array($categories)?implode(', ',$categories):'',
                        $run->started_at??$run->created_at,$run->initiated_by??'',
                    ]);
                }
            });
            foreach (DB::table('screening_matches')->select('category','review_status',DB::raw('COUNT(*) as total'))->where('organization_id',$organizationId)->groupBy('category','review_status')->get() as $row) {
                $this->writeCsvRow($output,['screening_candidate_status','',$row->total,$row->review_status,$row->category,'','']);
            }

            $auditTables = [
                ['kyc_customer_audit_logs','customer_id'],
                ['kyc_customer_review_logs','customer_id'],
                ['kyc_document_audit_logs','document_id'],
                ['kyc_ownership_audit_logs','relationship_id'],
                ['kyc_risk_audit_logs','assessment_id'],
                ['kyc_risk_methodology_audit_logs','methodology_id'],
                ['screening_audit_logs','screening_run_id'],
                ['compliance_case_audit_logs','case_id'],
                ['compliance_governance_audit_logs','subject_id'],
                ['platform_audit_logs',null],
            ];
            foreach ($auditTables as [$table,$subjectColumn]) {
                $query=DB::table($table)->where('organization_id',$organizationId)->orderBy('created_at')->orderBy('id');
                $query->chunk(500,function($events)use($output,$table,$subjectColumn):void{
                    foreach($events as $event){
                        $reference = $table;
                        $category = '';
                        if ($table === 'compliance_governance_audit_logs') {
                            $reference .= ':' . ($event->subject_type ?? 'unknown');
                            if (($event->subject_type ?? null) === 'provider_consent') {
                                $metadata = json_decode((string) ($event->metadata ?? ''), true);
                                $metadata = is_array($metadata) ? $metadata : [];
                                $safeParts = array_filter([
                                    $metadata['service'] ?? null,
                                    $metadata['provider_key'] ?? null,
                                    isset($metadata['provider_version']) ? 'v' . $metadata['provider_version'] : null,
                                    isset($metadata['scope_hash']) ? 'scope:' . substr((string) $metadata['scope_hash'], 0, 12) : null,
                                ], fn ($value) => is_string($value) && $value !== '');
                                $category = implode(' / ', $safeParts);
                            }
                        }
                        $this->writeCsvRow($output,[
                            'audit_event',
                            $subjectColumn ? ($event->{$subjectColumn} ?? '') : '',
                            $reference,
                            $event->action,
                            $category,
                            $event->created_at,
                            $event->user_id ?? '',
                        ]);
                    }
                });
            }
            fclose($output);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function exportFilingResponse(Request $request,int $filing)
    {
        $organizationId=$this->organizationId($request);
        $filing=RegulatoryFiling::where('organization_id',$organizationId)->findOrFail($filing);
        abort_unless(in_array($filing->status,['approved','filed'],true),409,'Only an MLRO-approved report response can be exported.');
        abort_unless($filing->report_template_snapshot && is_array($filing->report_data),404,'This filing has no structured template response.');

        $snapshot=$filing->report_template_snapshot;
        $answers=[];
        foreach($snapshot['fields']??[] as $field){
            $answers[$field['key']]=[
                'label'=>$field['label'],
                'value'=>$filing->report_data[$field['key']]??null,
            ];
        }
        $payload=[
            'format'=>'smartmlro.organization_defined_report_response.v1',
            'template'=>[
                'title'=>$snapshot['title'],
                'version'=>$snapshot['version'],
                'regulator'=>$snapshot['regulator']??null,
                'framework'=>$snapshot['framework']??null,
            ],
            'reporting_period'=>$filing->reporting_period,
            'due_date'=>$filing->due_date?->toDateString(),
            'approved_at'=>$filing->approved_at?->toIso8601String(),
            'answers'=>$answers,
            'notice'=>'Organization-defined SmartMLRO export. This is not a regulator-prescribed format and no regulator submission has occurred.',
        ];
        $filename='smartmlro-filing-'.$filing->id.'-v'.$filing->template_version.'.json';

        return response()->streamDownload(
            static function()use($payload):void{echo json_encode($payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);},
            $filename,
            ['Content-Type'=>'application/json; charset=UTF-8','Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff']
        );
    }

    private function writeRows($output,string $type,$query,callable $map):void
    {
        $query->chunk(500,function($rows)use($output,$type,$map):void{foreach($rows as $row){[$id,$reference,$status,$category,$date,$actor]=$map($row);$this->writeCsvRow($output,[$type,$id,$reference,$status,$category,$date,$actor]);}});
    }

    private function writeCsvRow($output,array $values):void
    {
        $values=array_map(function($value){$value=(string)($value??'');return preg_match('/^[\s=+@\-]/u',$value)?"'".$value:$value;},$values);
        fputcsv($output,$values);
    }

    public function storePolicy(Request $request)
    {
        $organizationId = $this->organizationId($request);
        $data = $request->validate([
            'title'=>['required','string','max:180'], 'policy_type'=>['required','string','max:60'],
            'content'=>['required','string','max:60000'], 'owner_id'=>$this->memberRule($organizationId),
            'effective_date'=>['nullable','date'], 'review_due_at'=>['nullable','date','after_or_equal:effective_date'],
        ]);
        DB::transaction(function() use($request,$organizationId,$data):void {
            DB::table('organizations')->where('id',$organizationId)->lockForUpdate()->first();
            $version=(int)CompliancePolicy::where('organization_id',$organizationId)->where('title',$data['title'])->where('policy_type',$data['policy_type'])->max('version')+1;
            $policy=CompliancePolicy::create(['organization_id'=>$organizationId,...$data,'version'=>$version,'status'=>'draft']);
            $this->audit($request,$organizationId,'policy',$policy->id,'policy_created',['status'=>'draft','version'=>$version]);
        });
        return back()->with('success','Policy saved as a draft. MLRO approval is required before it becomes active.');
    }

    public function activatePolicy(Request $request, int $policy)
    {
        $organizationId = $this->organizationId($request);
        DB::transaction(function () use ($request,$organizationId,$policy): void {
            DB::table('organizations')->where('id',$organizationId)->lockForUpdate()->first();
            $row = CompliancePolicy::where('organization_id',$organizationId)->lockForUpdate()->findOrFail($policy);
            if ($row->status !== 'draft') throw ValidationException::withMessages(['policy'=>'Only a draft policy can be approved.']);
            $previousVersions=CompliancePolicy::where('organization_id',$organizationId)->where('title',$row->title)->where('policy_type',$row->policy_type)->where('status','active')->get();
            foreach($previousVersions as $previous){$previous->update(['status'=>'retired']);$this->audit($request,$organizationId,'policy',$previous->id,'policy_version_retired',['version'=>$previous->version]);}
            $row->update(['status'=>'active','approved_by'=>$request->user()->id,'approved_at'=>now()]);
            $this->audit($request,$organizationId,'policy',$row->id,'policy_approved',['version'=>$row->version]);
        });
        return back()->with('success','Policy approved by the MLRO and marked active.');
    }

    public function updatePolicy(Request $request,int $policy)
    {
        $organizationId=$this->organizationId($request);
        $data=$request->validate([
            'title'=>['required','string','max:180'],'policy_type'=>['required','string','max:60'],
            'content'=>['required','string','max:60000'],'owner_id'=>$this->memberRule($organizationId),
            'effective_date'=>['nullable','date'],'review_due_at'=>['nullable','date','after_or_equal:effective_date'],
        ]);
        DB::transaction(function()use($request,$organizationId,$policy,$data):void{
            $row=CompliancePolicy::where('organization_id',$organizationId)->lockForUpdate()->findOrFail($policy);
            if($row->status!=='draft')throw ValidationException::withMessages(['policy'=>'Only a draft policy can be edited. Create a new version to change an active policy.']);
            $row->update($data);
            $this->audit($request,$organizationId,'policy',$row->id,'policy_draft_updated',['version'=>$row->version]);
        });
        return back()->with('success','Policy draft updated. Content is excluded from the audit metadata.');
    }

    public function storeObligation(Request $request)
    {
        $organizationId = $this->organizationId($request);
        $data = $request->validate([
            'title'=>['required','string','max:180'],'framework'=>['nullable','string','max:100'],
            'policy_id'=>['nullable','integer',Rule::exists('compliance_policies','id')->where('organization_id',$organizationId)->where('status','active')],
            'reference'=>['nullable','string','max:120'],'description'=>['nullable','string','max:10000'],
            'owner_id'=>$this->memberRule($organizationId),'due_date'=>['nullable','date'],
            'evidence_notes'=>['nullable','string','max:10000'],
        ]);
        DB::transaction(function()use($request,$organizationId,$data):void{$row=ComplianceObligation::create(['organization_id'=>$organizationId,...$data,'status'=>'not_started']);$this->audit($request,$organizationId,'obligation',$row->id,'obligation_created',['status'=>'not_started']);});
        return back()->with('success','Compliance obligation added to the organization register.');
    }

    public function updateObligation(Request $request,int $obligation)
    {
        $organizationId=$this->organizationId($request);
        $data=$request->validate([
            'status'=>['required',Rule::in(['not_started','in_progress','blocked','completed'])],
            'policy_id'=>['nullable','integer',Rule::exists('compliance_policies','id')->where('organization_id',$organizationId)->where('status','active')],
            'owner_id'=>$this->memberRule($organizationId),'due_date'=>['nullable','date'],
            'evidence_notes'=>['required_if:status,completed','nullable','string','max:10000'],
        ]);
        DB::transaction(function() use($request,$organizationId,$obligation,$data):void {
            $row=ComplianceObligation::where('organization_id',$organizationId)->lockForUpdate()->findOrFail($obligation);
            $oldValues=[
                'status'=>$row->status,
                'policy_id'=>$row->policy_id,
                'owner_id'=>$row->owner_id,
                'due_date'=>$row->due_date?->format('Y-m-d'),
                'evidence_notes'=>$row->evidence_notes,
            ];
            $nextStatus=$data['status'];
            $evidenceChanged=$oldValues['evidence_notes']!==($data['evidence_notes']??null);
            if($oldValues['status']==='completed' && $nextStatus==='completed' && $evidenceChanged){
                $nextStatus='in_progress';
            }
            $completionStarted=$nextStatus==='completed' && $oldValues['status']!=='completed';
            $row->update([
                ...$data,
                'status'=>$nextStatus,
                'completed_by'=>$nextStatus==='completed'
                    ?($completionStarted?$request->user()->id:$row->completed_by)
                    :null,
                'completed_at'=>$nextStatus==='completed'
                    ?($completionStarted?now():$row->completed_at)
                    :null,
            ]);
            $changedFields=[];
            if($oldValues['status']!==$row->status)$changedFields[]='status';
            if((int)($oldValues['policy_id']??0)!==(int)($row->policy_id??0))$changedFields[]='policy';
            if((int)($oldValues['owner_id']??0)!==(int)($row->owner_id??0))$changedFields[]='owner';
            if($oldValues['due_date']!==$row->due_date?->format('Y-m-d'))$changedFields[]='due_date';
            if($oldValues['evidence_notes']!==$row->evidence_notes)$changedFields[]='evidence_notes';
            if($changedFields!==[]){
                $this->audit($request,$organizationId,'obligation',$row->id,'obligation_updated',[
                    'changed_fields'=>$changedFields,
                    'status'=>['from'=>$oldValues['status'],'to'=>$row->status],
                    'evidence_content_recorded'=>false,
                ]);
            }
        });
        return back()->with('success','Obligation progress and evidence notes updated. Updating evidence on a completed obligation returns it to in-progress review.');
    }

    public function storeFiling(Request $request)
    {
        $organizationId=$this->organizationId($request);
        $data=$request->validate([
            'report_type'=>['required_without:report_template_id','nullable','string','max:120'],
            'report_template_id'=>['nullable','integer',Rule::exists('compliance_report_templates','id')->where('organization_id',$organizationId)->where('status','active')],
            'regulator'=>['nullable','string','max:120'],
            'reporting_period'=>['nullable','string','max:80'],'due_date'=>['nullable','date'],
            'filing_notes'=>['nullable','string','max:10000'],
        ]);
        DB::transaction(function()use($request,$organizationId,$data):void{
            DB::table('organizations')->where('id',$organizationId)->lockForUpdate()->first();
            $template=isset($data['report_template_id'])
                ? ComplianceReportTemplate::where('organization_id',$organizationId)->where('status','active')->lockForUpdate()->findOrFail($data['report_template_id'])
                : null;
            if($template){$data['report_type']=$template->title;$data['regulator']=$template->regulator;}
            $row=RegulatoryFiling::create([
                'organization_id'=>$organizationId,
                'report_template_id'=>$template?->id,
                'template_version'=>$template?->version,
                'report_template_snapshot'=>$template ? [
                    'title'=>$template->title,
                    'regulator'=>$template->regulator,
                    'framework'=>$template->framework,
                    'version'=>$template->version,
                    'fields'=>$template->fields,
                ] : null,
                'report_type'=>$data['report_type'],
                'regulator'=>$data['regulator']??null,
                'reporting_period'=>$data['reporting_period']??null,
                'due_date'=>$data['due_date']??null,
                'filing_notes'=>$data['filing_notes']??null,
                'status'=>'draft',
                'prepared_by'=>$request->user()->id,
            ]);
            $this->audit($request,$organizationId,'filing',$row->id,'filing_record_created',[
                'status'=>'draft','template_id'=>$template?->id,'template_version'=>$template?->version,
            ]);
        });
        return back()->with('success','Regulatory report record created as a draft.');
    }

    public function submitFiling(Request $request,int $filing)
    {
        $organizationId=$this->organizationId($request);
        $row=RegulatoryFiling::where('organization_id',$organizationId)->findOrFail($filing);
        $data=$request->validate(['filing_notes'=>['required','string','max:10000']]);
        $reportData = null;
        if ($row->report_template_snapshot) {
            $reportData = $this->validatedReportData($request, $row->report_template_snapshot);
        } elseif ($request->has('report_data')) {
            throw ValidationException::withMessages(['report_data'=>'This report has no approved template. Remove the unrecognized structured fields.']);
        }
        DB::transaction(function()use($request,$organizationId,$filing,$data,$reportData):void{$row=RegulatoryFiling::where('organization_id',$organizationId)->lockForUpdate()->findOrFail($filing);if($row->status!=='draft')throw ValidationException::withMessages(['filing'=>'Only a draft report can be submitted for MLRO review.']);$row->update(['filing_notes'=>$data['filing_notes'],'report_data'=>$reportData,'status'=>'pending_mlro']);$this->audit($request,$organizationId,'filing',$row->id,'filing_submitted_for_review',['status'=>'pending_mlro','template_version'=>$row->template_version,'field_count'=>is_array($reportData)?count($reportData):0]);});
        return back()->with('success','Report submitted to the MLRO. No submission to a regulator has occurred.');
    }

    public function storeReportTemplate(Request $request)
    {
        $organizationId=$this->organizationId($request);
        $data=$request->validate([
            'title'=>['required','string','max:120'],
            'regulator'=>['nullable','string','max:120'],
            'framework'=>['nullable','string','max:100'],
            'fields'=>['required','array','min:1','max:30'],
            'fields.*.key'=>['required','string','regex:/^[a-z][a-z0-9_]{0,39}$/','distinct'],
            'fields.*.label'=>['required','string','max:120'],
            'fields.*.type'=>['required',Rule::in(['text','textarea','date','number','boolean','select','multiselect'])],
            'fields.*.required'=>['nullable','boolean'],
            'fields.*.options'=>['nullable','string','max:2000'],
        ]);
        $fields=[];
        foreach($data['fields'] as $index=>$field){
            $options=array_values(array_unique(array_filter(array_map('trim',preg_split('/\\R/u',(string)($field['options']??'')) ?: []),fn($option)=>$option!=='')));
            if(in_array($field['type'],['select','multiselect'],true) && $options===[]){
                throw ValidationException::withMessages(["fields.{$index}.options"=>'Add at least one option for selection fields.']);
            }
            if(count($options)>30 || collect($options)->contains(fn($option)=>mb_strlen($option)>120)){
                throw ValidationException::withMessages(["fields.{$index}.options"=>'Selection fields may have up to 30 options, each no longer than 120 characters.']);
            }
            $fields[]=[
                'key'=>$field['key'],
                'label'=>$field['label'],
                'type'=>$field['type'],
                'required'=>(bool)($field['required']??false),
                'options'=>in_array($field['type'],['select','multiselect'],true)?$options:[],
            ];
        }
        DB::transaction(function()use($request,$organizationId,$data,$fields):void{
            DB::table('organizations')->where('id',$organizationId)->lockForUpdate()->first();
            $version=(int)ComplianceReportTemplate::where('organization_id',$organizationId)->where('title',$data['title'])->max('version')+1;
            $template=ComplianceReportTemplate::create([
                'organization_id'=>$organizationId,'title'=>$data['title'],'regulator'=>$data['regulator']??null,
                'framework'=>$data['framework']??null,'version'=>$version,'fields'=>$fields,'status'=>'draft',
                'created_by'=>$request->user()->id,
            ]);
            $this->audit($request,$organizationId,'report_template',$template->id,'report_template_created',['version'=>$version,'field_count'=>count($fields)]);
        });
        return back()->with('success','Report template saved as a draft. An MLRO must approve it before filing use.');
    }

    public function activateReportTemplate(Request $request,int $template)
    {
        $organizationId=$this->organizationId($request);
        DB::transaction(function()use($request,$organizationId,$template):void{
            DB::table('organizations')->where('id',$organizationId)->lockForUpdate()->first();
            $row=ComplianceReportTemplate::where('organization_id',$organizationId)->lockForUpdate()->findOrFail($template);
            if($row->status!=='draft')throw ValidationException::withMessages(['template'=>'Only a draft report template can be approved.']);
            $previous=ComplianceReportTemplate::where('organization_id',$organizationId)->where('title',$row->title)->where('status','active')->get();
            foreach($previous as $old){$old->update(['status'=>'retired']);$this->audit($request,$organizationId,'report_template',$old->id,'report_template_retired',['version'=>$old->version]);}
            $row->update(['status'=>'active','approved_by'=>$request->user()->id,'approved_at'=>now()]);
            $this->audit($request,$organizationId,'report_template',$row->id,'report_template_approved',['version'=>$row->version]);
        });
        return back()->with('success','Report template approved by the MLRO and available for new filing records.');
    }

    private function validatedReportData(Request $request,array $snapshot):array
    {
        $fields=$snapshot['fields']??[];
        $input=$request->input('report_data',[]);
        if(!is_array($input))throw ValidationException::withMessages(['report_data'=>'Report responses must be submitted as structured fields.']);
        $fieldKeys=array_column($fields,'key');
        $unknown=array_diff(array_keys($input),$fieldKeys);
        if($unknown!==[])throw ValidationException::withMessages(['report_data'=>'The report contains fields that are not in its approved template.']);
        foreach($fields as $field){if(($field['type']??null)==='boolean'&&!array_key_exists($field['key'],$input))$input[$field['key']]=false;}
        $rules=[];
        foreach($fields as $field){
            $key=$field['key'];$required=(bool)($field['required']??false);$prefix=$required?'required':'nullable';
            $rules["report_data.{$key}"]=match($field['type']){
                'text'=>[$prefix,'string','max:2000'],
                'textarea'=>[$prefix,'string','max:10000'],
                'date'=>[$prefix,'date'],
                'number'=>[$prefix,'numeric'],
                'boolean'=>['required','boolean'],
                'select'=>[$prefix,'string',Rule::in($field['options']??[])],
                'multiselect'=>[$prefix,'array','max:30'],
                default=>throw ValidationException::withMessages(['report_data'=>'The approved template contains an unsupported field type.']),
            };
            if(($field['type']??null)==='multiselect')$rules["report_data.{$key}.*"]=['string',Rule::in($field['options']??[])];
        }
        $validated=Validator::make(['report_data'=>$input],$rules)->validate();
        return $validated['report_data']??[];
    }

    public function approveFiling(Request $request,int $filing)
    {
        $organizationId=$this->organizationId($request);
        $data=$request->validate(['decision'=>['required',Rule::in(['approved','returned'])],'decision_notes'=>['required','string','max:10000']]);
        DB::transaction(function()use($request,$organizationId,$filing,$data):void{$row=RegulatoryFiling::where('organization_id',$organizationId)->lockForUpdate()->findOrFail($filing);if($row->status!=='pending_mlro')throw ValidationException::withMessages(['filing'=>'This report is not awaiting MLRO review.']);$row->update(['status'=>$data['decision']==='approved'?'approved':'draft','decision_notes'=>$data['decision_notes'],'approved_by'=>$data['decision']==='approved'?$request->user()->id:null,'approved_at'=>$data['decision']==='approved'?now():null]);$this->audit($request,$organizationId,'filing',$row->id,'filing_mlro_'.$data['decision'],['status'=>$row->status]);});
        return back()->with('success',$data['decision']==='approved'?'MLRO approved the report record. Record external filing only after submission has actually occurred.':'Report returned to draft for changes.');
    }

    public function markFilingFiled(Request $request,int $filing)
    {
        $organizationId=$this->organizationId($request);
        $data=$request->validate(['submission_reference'=>['required','string','max:180']]);
        DB::transaction(function()use($request,$organizationId,$filing,$data):void{$row=RegulatoryFiling::where('organization_id',$organizationId)->lockForUpdate()->findOrFail($filing);if($row->status!=='approved')throw ValidationException::withMessages(['filing'=>'Only an MLRO-approved report can be recorded as filed.']);$row->update(['status'=>'filed','submission_reference'=>$data['submission_reference'],'filed_at'=>now()]);$this->audit($request,$organizationId,'filing',$row->id,'filing_submission_recorded',['status'=>'filed']);});
        return back()->with('success','Filing submission recorded. The supplied reference is retained as an organization record.');
    }

    private function memberRule(int $organizationId): array
    {
        return ['nullable','integer',Rule::exists('organization_user','user_id')->where('organization_id',$organizationId)->where('status','active')];
    }

    private function audit(Request $request,int $organizationId,string $type,int $id,string $action,?array $metadata=null):void
    {
        ComplianceGovernanceAuditLog::create(['organization_id'=>$organizationId,'subject_type'=>$type,'subject_id'=>$id,'user_id'=>$request->user()->id,'action'=>$action,'metadata'=>$metadata]);
    }

    private function organizationId(Request $request):int { return (int)$request->attributes->get('currentOrganization')->id; }
}
