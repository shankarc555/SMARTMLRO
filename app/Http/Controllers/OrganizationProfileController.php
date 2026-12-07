<?php

namespace App\Http\Controllers;

use App\Models\ComplianceGovernanceAuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrganizationProfileController extends Controller
{
    public function edit(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');

        return view('workspace.profile', [
            'organization' => $organization,
            'tradingName' => data_get($organization->settings, 'trading_name', ''),
            'businessActivity' => data_get($organization->settings, 'business_activity', ''),
            'primaryRegulator' => data_get($organization->settings, 'primary_regulator', ''),
            'registrationReference' => data_get($organization->settings, 'registration_reference', ''),
        ]);
    }

    public function update(Request $request)
    {
        $organization = $request->attributes->get('currentOrganization');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'trading_name' => ['nullable', 'string', 'max:255'],
            'country_code' => ['required', 'string', 'size:2', 'regex:/^[A-Za-z]{2}$/'],
            'entity_type' => ['nullable', 'string', 'max:80'],
            'regulatory_framework' => ['nullable', 'string', 'max:120'],
            'business_activity' => ['nullable', 'string', 'max:160'],
            'primary_regulator' => ['nullable', 'string', 'max:160'],
            'registration_reference' => ['nullable', 'string', 'max:120'],
        ]);
        $validated['country_code'] = strtoupper($validated['country_code']);

        DB::transaction(function () use ($request, $organization, $validated): void {
            $record = $organization->newQuery()->whereKey($organization->id)->lockForUpdate()->firstOrFail();
            $settings = is_array($record->settings) ? $record->settings : [];
            $oldTradingName = (string) ($settings['trading_name'] ?? '');
            $newTradingName = trim((string) ($validated['trading_name'] ?? ''));
            if ($newTradingName === '') unset($settings['trading_name']);
            else $settings['trading_name'] = $newTradingName;
            $oldActivity = (string) ($settings['business_activity'] ?? '');
            $newActivity = trim((string) ($validated['business_activity'] ?? ''));
            if ($newActivity === '') unset($settings['business_activity']);
            else $settings['business_activity'] = $newActivity;
            $oldRegulator = (string) ($settings['primary_regulator'] ?? '');
            $newRegulator = trim((string) ($validated['primary_regulator'] ?? ''));
            if ($newRegulator === '') unset($settings['primary_regulator']);
            else $settings['primary_regulator'] = $newRegulator;
            $oldRegistrationReference = (string) ($settings['registration_reference'] ?? '');
            $newRegistrationReference = trim((string) ($validated['registration_reference'] ?? ''));
            if ($newRegistrationReference === '') unset($settings['registration_reference']);
            else $settings['registration_reference'] = $newRegistrationReference;

            $changes = [];
            foreach (['name','legal_name','country_code','entity_type','regulatory_framework'] as $field) {
                $newValue = trim((string) ($validated[$field] ?? ''));
                if ($newValue === '') $newValue = null;
                if ((string) ($record->{$field} ?? '') !== (string) ($newValue ?? '')) $changes[] = $field;
                $record->{$field} = $newValue;
            }
            if ($oldActivity !== $newActivity) $changes[] = 'business_activity';
            if ($oldTradingName !== $newTradingName) $changes[] = 'trading_name';
            if ($oldRegulator !== $newRegulator) $changes[] = 'primary_regulator';
            if ($oldRegistrationReference !== $newRegistrationReference) $changes[] = 'registration_reference';
            $record->settings = $settings;
            $record->save();

            if ($changes !== []) {
                ComplianceGovernanceAuditLog::create([
                    'organization_id' => $record->id,
                    'subject_type' => 'organization_profile',
                    'subject_id' => $record->id,
                    'user_id' => $request->user()->id,
                    'action' => 'organization_profile_updated',
                    'metadata' => ['changed_fields' => array_values($changes)],
                    'created_at' => now(),
                ]);
            }
        });

        return back()->with('success', 'Organization profile saved. The change history records field names, not submitted values.');
    }
}
