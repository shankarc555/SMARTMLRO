<?php

namespace App\Http\Controllers;

use App\Models\PlatformProviderSetting;
use App\Services\IntegrationProviderCatalog;
use App\Services\PlatformProviderConfiguration;
use App\Services\Screening\ScreeningProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PlatformIntegrationController extends Controller
{
    public function index(PlatformProviderConfiguration $configuration, IntegrationProviderCatalog $providers)
    {
        $settings = $configuration->record();
        $safeSettings = $configuration->summary($settings);
        $screening = $providers->screening();
        $registeredProviders = [];
        foreach (array_keys($this->registeredScreeningAdapters()) as $key) {
            $class = config('screening.adapters.' . $key);
            if (is_string($class) && class_exists($class)) {
                $adapter = app($class);
                $registeredProviders[$key] = method_exists($adapter, 'label') ? $adapter->label() : $key;
            }
        }

        return view('platform.integrations', [
            'settings' => $safeSettings,
            'screening' => $screening,
            'registeredProviders' => $registeredProviders,
            'copilotProvider' => config('ai_copilot.provider', 'disabled'),
            'copilotGate' => (bool) config('ai_copilot.external_data_approved'),
            'copilotAdapterRegistered' => array_key_exists((string) config('ai_copilot.provider'), config('ai_copilot.adapters', [])),
        ]);
    }

    public function update(Request $request, PlatformProviderConfiguration $configuration)
    {
        $registered = array_keys($this->registeredScreeningAdapters());
        $validated = $request->validate([
            'screening_provider' => ['required', Rule::in($registered)],
            'screening_external_data_approved' => ['required', 'boolean'],
            'screening_api_key_mode' => ['required', Rule::in(['environment', 'platform'])],
            'screening_api_key' => ['nullable', 'string', 'max:4096'],
            'clear_platform_credential' => ['nullable', 'boolean'],
            'screening_match_threshold' => ['required', 'numeric', 'min:0.01', 'max:1'],
            'screening_match_limit' => ['required', 'integer', 'min:1', 'max:100'],
            'screening_terms_reference' => ['nullable', 'string', 'max:255'],
            'screening_terms_version' => ['nullable', 'string', 'max:120'],
            'screening_terms_reviewed' => ['nullable', 'accepted'],
        ]);
        $previous = $configuration->record();
        $gate = (bool) $validated['screening_external_data_approved'];
        $isExternal = $validated['screening_provider'] !== 'synthetic_demo';

        $apiKey = trim((string) ($validated['screening_api_key'] ?? ''));
        if ($validated['screening_api_key_mode'] === 'environment' && $apiKey !== '') {
            throw ValidationException::withMessages(['screening_api_key' => 'Choose the encrypted platform credential source to store a new API key.']);
        }
        if ($request->boolean('clear_platform_credential') && $apiKey !== '') {
            throw ValidationException::withMessages(['clear_platform_credential' => 'Clear the stored credential in a separate save without entering a replacement key.']);
        }
        if (($validated['screening_api_key_mode'] ?? 'environment') === 'platform'
            && $apiKey === ''
            && !$configuration->platformApiKey($previous)) {
            throw ValidationException::withMessages(['screening_api_key' => 'Enter an API key before selecting the encrypted platform credential.']);
        }
        if ($request->boolean('clear_platform_credential') && $validated['screening_api_key_mode'] !== 'environment') {
            throw ValidationException::withMessages(['clear_platform_credential' => 'Switch to the environment credential source before removing the stored platform credential.']);
        }
        if ($gate && !$isExternal) {
            throw ValidationException::withMessages(['screening_external_data_approved' => 'The application transfer gate can only be enabled for a registered external screening provider.']);
        }
        $effectiveKey = ($validated['screening_api_key_mode'] ?? 'environment') === 'platform'
            ? ($apiKey !== '' ? $apiKey : (string) $configuration->platformApiKey($previous))
            : (string) config('screening.opensanctions.api_key');
        if ($gate && (empty($validated['screening_terms_reference']) || empty($validated['screening_terms_version']) || !$request->boolean('screening_terms_reviewed'))) {
            throw ValidationException::withMessages(['screening_terms_reviewed' => 'Record the reviewed provider terms and confirm review before enabling external screening.']);
        }
        if ($gate) {
            config([
                'screening.provider' => $validated['screening_provider'],
                'screening.external_data_approved' => true,
                'screening.opensanctions.api_key' => $effectiveKey,
                'screening.opensanctions.threshold' => (float) $validated['screening_match_threshold'],
                'screening.opensanctions.limit' => (int) $validated['screening_match_limit'],
            ]);
            $adapterClass = config('screening.adapters.' . $validated['screening_provider']);
            if (!is_string($adapterClass) || !class_exists($adapterClass)
                || !is_subclass_of($adapterClass, ScreeningProvider::class)) {
                throw ValidationException::withMessages(['screening_provider' => 'The selected screening adapter is not available.']);
            }
            $adapter = app($adapterClass);
            if (!$adapter->isReady()) {
                $readiness = method_exists($adapter, 'readinessStatement')
                    ? $adapter->readinessStatement()
                    : 'Complete the selected provider setup before enabling external screening.';
                throw ValidationException::withMessages(['screening_external_data_approved' => $readiness]);
            }
        }

        $mode = $validated['screening_api_key_mode'];
        $ciphertext = $request->boolean('clear_platform_credential')
            ? null
            : ($mode === 'platform' && $apiKey !== '' ? Crypt::encryptString($apiKey) : $previous?->screening_api_key_ciphertext);
        $before = [
            'screening_provider' => $previous?->screening_provider ?? config('screening.provider'),
            'application_gate' => $previous?->screening_external_data_approved ?? (bool) config('screening.external_data_approved'),
            'credential_mode' => $previous?->screening_api_key_mode ?? 'environment',
            'platform_credential_configured' => (bool) $previous?->screening_api_key_ciphertext,
            'threshold' => $previous?->screening_match_threshold ?? (float) config('screening.opensanctions.threshold'),
            'limit' => $previous?->screening_match_limit ?? (int) config('screening.opensanctions.limit'),
        ];

        DB::transaction(function () use ($request, $validated, $gate, $mode, $ciphertext, $previous, $before): void {
            DB::table('platform_provider_settings')->lockForUpdate()->where('id', 1)->first();
            $record = PlatformProviderSetting::query()->find(1) ?? new PlatformProviderSetting(['id' => 1]);
            $record->fill([
                'screening_provider' => $validated['screening_provider'],
                'screening_external_data_approved' => $gate,
                'screening_api_key_mode' => $mode,
                'screening_api_key_ciphertext' => $ciphertext,
                'screening_match_threshold' => $validated['screening_match_threshold'],
                'screening_match_limit' => $validated['screening_match_limit'],
                'screening_terms_reference' => $validated['screening_terms_reference'] ?? null,
                'screening_terms_version' => $validated['screening_terms_version'] ?? null,
                'updated_by' => $request->user()->id,
            ]);
            $record->save();

            $after = [
                'screening_provider' => $record->screening_provider,
                'application_gate' => $record->screening_external_data_approved,
                'credential_mode' => $record->screening_api_key_mode,
                'platform_credential_configured' => (bool) $record->screening_api_key_ciphertext,
                'threshold' => $record->screening_match_threshold,
                'limit' => $record->screening_match_limit,
            ];
            $changedFields = array_keys(array_filter($after, fn ($value, $key): bool => ($before[$key] ?? null) !== $value, ARRAY_FILTER_USE_BOTH));
            if (($previous?->screening_terms_reference ?? null) !== $record->screening_terms_reference) $changedFields[] = 'terms_reference';
            if (($previous?->screening_terms_version ?? null) !== $record->screening_terms_version) $changedFields[] = 'terms_version';
            if (trim((string) ($request->input('screening_api_key') ?? '')) !== '') $changedFields[] = 'api_key_rotated';

            DB::table('platform_audit_logs')->insert([
                'organization_id' => null,
                'user_id' => $request->user()->id,
                'action' => 'platform_provider_settings_updated',
                'metadata' => json_encode(['changed_fields' => array_values(array_unique($changedFields)), 'before' => $before, 'after' => $after], JSON_THROW_ON_ERROR),
                'created_at' => now(),
            ]);
        });

        return back()->with('success', 'Platform screening configuration saved. API credentials are never shown or written to audit metadata; organization MLRO consent remains separately required.');
    }

    private function registeredScreeningAdapters(): array
    {
        $adapters = config('screening.adapters', []);
        if (!app()->environment(['local', 'testing'])) {
            unset($adapters['synthetic_demo']);
        }

        return $adapters;
    }
}
