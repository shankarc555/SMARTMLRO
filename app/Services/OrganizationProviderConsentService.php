<?php

namespace App\Services;

use App\Models\OrganizationProviderConsent;

class OrganizationProviderConsentService
{
    public function scopeHash(array $provider): string
    {
        return hash('sha256', (string) $provider['scope']);
    }

    public function current(int $organizationId, array $provider): ?OrganizationProviderConsent
    {
        if (empty($provider['configured']) || empty($provider['external'])) return null;
        return OrganizationProviderConsent::where('organization_id',$organizationId)
            ->where('service',$provider['service'])
            ->where('provider_key',$provider['key'])
            ->where('provider_version',$provider['version'])
            ->where('scope_hash',$this->scopeHash($provider))
            ->whereNotNull('approved_at')->whereNull('revoked_at')
            ->latest('approved_at')->first();
    }

    public function allows(int $organizationId, array $provider): bool
    {
        return !$provider['external'] || $this->current($organizationId,$provider) !== null;
    }
}
