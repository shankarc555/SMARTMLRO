<?php

namespace App\Services;

use App\Models\PlatformProviderSetting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class PlatformProviderConfiguration
{
    public function applyScreeningOverrides(): void
    {
        $settings = $this->record();
        if (!$settings) return;

        config([
            'screening.provider' => $settings->screening_provider,
            'screening.external_data_approved' => $settings->screening_external_data_approved,
            'screening.opensanctions.threshold' => $settings->screening_match_threshold,
            'screening.opensanctions.limit' => $settings->screening_match_limit,
        ]);

        if ($settings->screening_api_key_mode === 'platform') {
            config(['screening.opensanctions.api_key' => $this->platformApiKey($settings) ?? '']);
        }
    }

    public function record(): ?PlatformProviderSetting
    {
        if (!Schema::hasTable('platform_provider_settings')) return null;
        return PlatformProviderSetting::query()->find(1);
    }

    public function platformApiKey(?PlatformProviderSetting $settings = null): ?string
    {
        $settings ??= $this->record();
        if (!$settings?->screening_api_key_ciphertext) return null;

        try {
            return Crypt::decryptString($settings->screening_api_key_ciphertext);
        } catch (Throwable) {
            return null;
        }
    }

    /** Safe status only; secret values are never returned. */
    public function summary(?PlatformProviderSetting $settings = null): array
    {
        $settings ??= $this->record();
        $mode = $settings?->screening_api_key_mode ?? 'environment';
        $platformCredential = $mode === 'platform' ? $this->platformApiKey($settings) : null;
        $environmentCredential = trim((string) config('screening.opensanctions.api_key')) !== '';

        return [
            'record_exists' => $settings !== null,
            'credential_mode' => $mode,
            'platform_credential_configured' => $platformCredential !== null && $platformCredential !== '',
            'environment_credential_configured' => $environmentCredential,
            'effective_credential_configured' => $mode === 'platform'
                ? ($platformCredential !== null && $platformCredential !== '')
                : $environmentCredential,
            'credential_decryption_error' => $mode === 'platform'
                && $settings?->screening_api_key_ciphertext !== null
                && $platformCredential === null,
            'screening_provider' => $settings?->screening_provider ?? config('screening.provider'),
            'application_gate' => $settings?->screening_external_data_approved ?? (bool) config('screening.external_data_approved'),
            'threshold' => $settings?->screening_match_threshold ?? (float) config('screening.opensanctions.threshold'),
            'limit' => $settings?->screening_match_limit ?? (int) config('screening.opensanctions.limit'),
            'terms_reference' => $settings?->screening_terms_reference,
            'terms_version' => $settings?->screening_terms_version,
        ];
    }
}
