<?php

namespace App\Services;

use App\Models\KycCustomer;
use App\Models\KycOwnershipRelationship;
use Illuminate\Support\Collection;

class KycOwnershipTraceService
{
    /**
     * Trace verified direct shareholdings through corporate intermediaries.
     * Percentages are presented as calculated interests and are not treated as
     * an automatic regulatory UBO classification.
     *
     * @return array<int, array{customer: KycCustomer, percentage: float, paths: array<int, string>, path_details: array<int, array{shares: array<int, float>, effective_percentage: float}>}>
     */
    public function verifiedNaturalPersonInterests(int $customerId, int $organizationId): array
    {
        $byOwnedCustomer = KycOwnershipRelationship::with('ownerCustomer')
            ->where('organization_id', $organizationId)
            ->where('status', 'active')
            ->where('verification_status', 'verified')
            ->where('relationship_type', 'shareholder')
            ->get()
            ->groupBy('owned_customer_id');

        $interests = [];
        $walk = function (int $ownedId, float $multiplier, array $path, array $shareSteps, array $seen) use (
            &$walk,
            &$interests,
            $byOwnedCustomer
        ): void {
            /** @var Collection<int, KycOwnershipRelationship> $relationships */
            $relationships = $byOwnedCustomer->get($ownedId, collect());

            foreach ($relationships as $relationship) {
                $owner = $relationship->ownerCustomer;
                if (!$owner || isset($seen[$owner->id])) {
                    continue;
                }

                $effectiveInterest = $multiplier * ((float) $relationship->ownership_percentage / 100);
                $nextPath = [...$path, $owner->legal_name];
                $nextShareSteps = [...$shareSteps, (float) $relationship->ownership_percentage];

                if ($owner->customer_type === 'individual') {
                    $interests[$owner->id] ??= [
                        'customer' => $owner,
                        'percentage' => 0.0,
                        'paths' => [],
                        'path_details' => [],
                    ];
                    $interests[$owner->id]['percentage'] += $effectiveInterest;
                    $interests[$owner->id]['paths'][] = implode(' → ', $nextPath);
                    $interests[$owner->id]['path_details'][] = [
                        'shares' => $nextShareSteps,
                        'effective_percentage' => round($effectiveInterest * 100, 4),
                    ];
                    continue;
                }

                $nextSeen = $seen;
                $nextSeen[$owner->id] = true;
                $walk($owner->id, $effectiveInterest, $nextPath, $nextShareSteps, $nextSeen);
            }
        };

        $walk($customerId, 1.0, [], [], [$customerId => true]);

        foreach ($interests as &$interest) {
            $interest['percentage'] = round($interest['percentage'] * 100, 4);
            $interest['paths'] = array_values($interest['paths']);
            $interest['path_details'] = array_values($interest['path_details']);
        }
        unset($interest);

        return array_values($interests);
    }
}
