<?php

namespace App\Http\Controllers;

use App\Models\KycRiskMethodology;
use App\Models\KycRiskMethodologyAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class KycRiskMethodologyController extends Controller
{
    private const FACTORS = [
        'customer_profile',
        'geographic_exposure',
        'products_services',
        'delivery_channel',
        'transaction_profile',
        'ownership_transparency',
    ];

    public function index(Request $request)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $methodologies = KycRiskMethodology::with('creator')
            ->where('organization_id', $organizationId)
            ->latest('version')
            ->get();
        $activeMethodology = $methodologies->firstWhere('is_active', true);
        $auditLogs = KycRiskMethodologyAuditLog::with('user')
            ->where('organization_id', $organizationId)
            ->whereIn('methodology_id', $methodologies->pluck('id'))
            ->latest('created_at')->get()->groupBy('methodology_id');

        return view('kyc.risk.methodology', [
            'methodologies' => $methodologies,
            'activeMethodology' => $activeMethodology,
            'auditLogs' => $auditLogs,
            'factors' => self::FACTORS,
        ]);
    }

    public function store(Request $request)
    {
        $organizationId = (int) $request->attributes->get('currentOrganization')->id;
        $rules = [
            'low_max' => ['required', 'numeric', 'min:0', 'max:100'],
            'medium_max' => ['required', 'numeric', 'min:0', 'max:100'],
            'high_max' => ['required', 'numeric', 'min:0', 'max:100'],
        ];
        foreach (['low', 'medium', 'high', 'very_high'] as $rating) {
            $rules["review_intervals.{$rating}"] = ['nullable', 'integer', 'min:1', 'max:120'];
        }
        $rules['edd_trigger_ratings'] = ['nullable', 'array'];
        $rules['edd_trigger_ratings.*'] = [Rule::in(['low', 'medium', 'high', 'very_high'])];
        foreach (self::FACTORS as $factor) {
            $rules["factor_weights.{$factor}"] = ['required', 'integer', 'min:0', 'max:100'];
        }

        $validated = $request->validate($rules);
        $weights = $validated['factor_weights'];
        $reviewIntervals = [];
        foreach (['low', 'medium', 'high', 'very_high'] as $rating) {
            $interval = $validated['review_intervals'][$rating] ?? null;
            $reviewIntervals[$rating] = $interval === null || $interval === '' ? null : (int) $interval;
        }
        $eddTriggerRatings = array_values(array_unique($validated['edd_trigger_ratings'] ?? []));

        if (array_sum($weights) !== 100) {
            throw ValidationException::withMessages([
                'factor_weights' => 'Risk factor weights must add up to exactly 100%.',
            ]);
        }

        if (!((float) $validated['low_max'] < (float) $validated['medium_max']
            && (float) $validated['medium_max'] < (float) $validated['high_max'])) {
            throw ValidationException::withMessages([
                'low_max' => 'Rating thresholds must increase from low to medium to high.',
            ]);
        }

        DB::transaction(function () use ($request, $organizationId, $validated, $weights): void {
            DB::table('organizations')->where('id', $organizationId)->lockForUpdate()->first();

            $version = ((int) KycRiskMethodology::where('organization_id', $organizationId)
                ->max('version')) + 1;

            $previous = KycRiskMethodology::where('organization_id', $organizationId)
                ->where('is_active', true)->lockForUpdate()->get();
            foreach ($previous as $methodology) {
                $methodology->update(['is_active' => false]);
                KycRiskMethodologyAuditLog::create([
                    'organization_id' => $organizationId,
                    'methodology_id' => $methodology->id,
                    'user_id' => $request->user()->id,
                    'action' => 'methodology_superseded',
                    'metadata' => ['superseded_by_version' => $version],
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]);
            }

            $methodology = KycRiskMethodology::create([
                'organization_id' => $organizationId,
                'version' => $version,
                'factor_weights' => $weights,
                'review_intervals' => $reviewIntervals,
                'edd_trigger_ratings' => $eddTriggerRatings,
                'low_max' => $validated['low_max'],
                'medium_max' => $validated['medium_max'],
                'high_max' => $validated['high_max'],
                'is_active' => true,
                'created_by' => $request->user()->id,
            ]);
            KycRiskMethodologyAuditLog::create([
                'organization_id' => $organizationId,
                'methodology_id' => $methodology->id,
                'user_id' => $request->user()->id,
                'action' => 'methodology_published',
                'metadata' => [
                    'version' => $version,
                    'factor_weights' => $weights,
                    'review_intervals' => $reviewIntervals,
                    'edd_trigger_ratings' => $eddTriggerRatings,
                    'thresholds' => [
                        'low_max' => $validated['low_max'],
                        'medium_max' => $validated['medium_max'],
                        'high_max' => $validated['high_max'],
                    ],
                ],
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);
        });

        return back()->with('success', 'Risk methodology saved as a new version. Previous assessments retain their original methodology snapshot.');
    }
}
