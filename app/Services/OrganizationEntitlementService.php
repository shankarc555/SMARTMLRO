<?php

namespace App\Services;

use App\Models\OrganizationSubscription;

class OrganizationEntitlementService
{
    public function allows(int $organizationId, string $feature): bool
    {
        $subscription = OrganizationSubscription::where('organization_id', $organizationId)->first();
        if (!$subscription) return false;
        if (in_array($subscription->status, ['suspended', 'cancelled'], true)) return false;
        if ($subscription->features === null || !in_array($feature, $subscription->features, true)) return false;
        if ($subscription->period_starts_at !== null && today()->lt($subscription->period_starts_at)) return false;
        if ($subscription->status === 'trialing'
            && ($subscription->period_ends_at === null || today()->gt($subscription->period_ends_at))) {
            return false;
        }
        if ($subscription->status === 'past_due'
            && $subscription->past_due_grace_days !== null
            && $subscription->period_ends_at !== null
            && today()->gt($subscription->period_ends_at->copy()->addDays((int) $subscription->past_due_grace_days))) {
            return false;
        }

        if (in_array($feature, ['kyc_documents', 'ownership', 'risk_edd', 'screening', 'case_management'], true)
            && !$this->allows($organizationId, 'kyc')) {
            return false;
        }

        return true;
    }
}
