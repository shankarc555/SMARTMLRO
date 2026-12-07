<?php

namespace App\Services;

use App\Models\ComplianceCase;
use App\Models\KycCustomer;
use App\Models\KycOwnershipRelationship;

final class ComplianceInvestigationGraphService
{
    private const MAX_RELATED_CASES = 12;
    private const MAX_OWNERSHIP_LINKS = 16;

    /** Build a small graph only from persisted, tenant-scoped case relationships. */
    public function forCase(
        ComplianceCase $case,
        int $organizationId,
        bool $canViewCustomers,
        bool $canViewOwnership,
        bool $canViewScreening
    ): array
    {
        $nodes = [];
        $edges = [];
        $customer = KycCustomer::where('organization_id', $organizationId)
            ->find($case->customer_id);

        $nodes['case:' . $case->id] = [
            'id' => 'case:' . $case->id,
            'kind' => 'case',
            'label' => (string) $case->case_reference,
            'detail' => ucfirst(str_replace('_', ' ', (string) $case->case_type)) . ' · ' . ucfirst(str_replace('_', ' ', (string) $case->status)),
            'url' => route('cases.show', $case->id),
            'x' => 345,
            'y' => 190,
        ];

        if ($customer) {
            $customerNodeId = 'customer:' . $customer->id;
            $nodes[$customerNodeId] = $this->customerNode($customer, 345, 48, $canViewCustomers);
            $edges[] = $this->edge($customerNodeId, 'case:' . $case->id, 'customer on case');

            $relatedCases = ComplianceCase::where('organization_id', $organizationId)
                ->where('customer_id', $customer->id)
                ->whereKeyNot($case->id)
                ->latest('created_at')
                ->limit(self::MAX_RELATED_CASES + 1)
                ->get(['id', 'case_reference', 'case_type', 'status']);

            foreach ($relatedCases->take(self::MAX_RELATED_CASES) as $index => $relatedCase) {
                $id = 'case:' . $relatedCase->id;
                $nodes[$id] = [
                    'id' => $id,
                    'kind' => 'case',
                    'label' => (string) $relatedCase->case_reference,
                    'detail' => ucfirst(str_replace('_', ' ', (string) $relatedCase->case_type)) . ' · ' . ucfirst(str_replace('_', ' ', (string) $relatedCase->status)),
                    'url' => route('cases.show', $relatedCase->id),
                    'x' => 600,
                    'y' => 58 + ($index * 94),
                ];
                $edges[] = $this->edge($customerNodeId, $id, 'same customer');
            }

            $ownership = $canViewOwnership ? KycOwnershipRelationship::with(['ownedCustomer', 'ownerCustomer'])
                ->where('organization_id', $organizationId)
                ->where(function ($query) use ($customer): void {
                    $query->where('owned_customer_id', $customer->id)
                        ->orWhere('owner_customer_id', $customer->id);
                })
                ->whereHas('ownedCustomer', fn ($query) => $query->where('organization_id', $organizationId))
                ->whereHas('ownerCustomer', fn ($query) => $query->where('organization_id', $organizationId))
                ->orderByDesc('status')
                ->orderBy('id')
                ->limit(self::MAX_OWNERSHIP_LINKS + 1)
                ->get() : collect();

            foreach ($ownership->take(self::MAX_OWNERSHIP_LINKS) as $index => $link) {
                $owned = $link->ownedCustomer;
                $owner = $link->ownerCustomer;
                if (!$owned || !$owner) continue;
                foreach ([$owned, $owner] as $relatedCustomer) {
                    $id = 'customer:' . $relatedCustomer->id;
                    if (!isset($nodes[$id])) {
                        $nodes[$id] = $this->customerNode(
                            $relatedCustomer,
                            $relatedCustomer->id === $customer->id ? 345 : ($relatedCustomer->id === $owner->id ? 70 : 70),
                            $relatedCustomer->id === $customer->id ? 48 : 58 + ($index * 94),
                            $canViewCustomers
                        );
                    }
                }

                $ownerId = 'customer:' . $owner->id;
                $ownedId = 'customer:' . $owned->id;
                $label = $link->relationship_type === 'shareholder'
                    ? 'shareholder · ' . ($link->ownership_percentage === null ? 'share % unavailable' : number_format((float) $link->ownership_percentage, 4) . '%')
                    : 'control person';
                $label .= ' · ' . (string) $link->verification_status . ' · ' . (string) $link->status;
                $edges[] = $this->edge($ownerId, $ownedId, $label);
            }
        }

        if ($case->screening_match_id) {
            $match = $case->screeningMatch;
            $run = $match?->run;
            if ($canViewScreening && $match
                && (int) $match->organization_id === $organizationId
                && $run
                && (int) $run->organization_id === $organizationId
                && (int) $run->customer_id === (int) $case->customer_id) {
                $id = 'match:' . $match->id;
                $nodes[$id] = [
                    'id' => $id,
                    'kind' => 'screening candidate',
                    'label' => (string) $match->candidate_name,
                    'detail' => ucfirst(str_replace('_', ' ', (string) $match->category)) . ' · ' . ucfirst(str_replace('_', ' ', (string) $match->review_status)) . ' · ' . (string) $match->source_name,
                    'url' => route('kyc.customers.screening.index', $run->customer_id),
                    'x' => 600,
                    'y' => 58 + (($relatedCases ?? collect())->take(self::MAX_RELATED_CASES)->count() * 94),
                ];
                $edges[] = $this->edge('case:' . $case->id, $id, 'explicit screening escalation link');
            }
        }

        $nodeLookup = $nodes;
        foreach ($edges as &$edge) {
            $from = $nodeLookup[$edge['from']] ?? null;
            $to = $nodeLookup[$edge['to']] ?? null;
            if (!$from || !$to) continue;
            $startX = $from['x'] + 99;
            $startY = $from['y'] + 36;
            $endX = $to['x'] + 99;
            $endY = $to['y'] + 36;
            $midX = ($startX + $endX) / 2;
            $midY = ($startY + $endY) / 2;
            $edge['path'] = sprintf('M %.1f %.1f C %.1f %.1f, %.1f %.1f, %.1f %.1f', $startX, $startY, $midX, $startY, $midX, $endY, $endX, $endY);
            $edge['label_x'] = $midX;
            $edge['label_y'] = $midY - 5;
        }
        unset($edge);

        return [
            'nodes' => array_values($nodes),
            'edges' => $edges,
            'width' => 860,
            'height' => max(280, min(1300, 116 + max(self::MAX_RELATED_CASES, self::MAX_OWNERSHIP_LINKS) * 94)),
            'truncated' => ($relatedCases ?? collect())->count() > self::MAX_RELATED_CASES
                || ($ownership ?? collect())->count() > self::MAX_OWNERSHIP_LINKS,
            'limits' => ['related_cases' => self::MAX_RELATED_CASES, 'ownership_links' => self::MAX_OWNERSHIP_LINKS],
        ];
    }

    private function customerNode(KycCustomer $customer, int $x, int $y, bool $canViewCustomers): array
    {
        return [
            'id' => 'customer:' . $customer->id,
            'kind' => 'customer',
            'label' => (string) $customer->legal_name,
            'detail' => (string) $customer->customer_reference . ' · ' . ucfirst((string) $customer->customer_type),
            'url' => $canViewCustomers ? route('kyc.customers.show', $customer->id) : null,
            'x' => $x,
            'y' => $y,
        ];
    }

    private function edge(string $from, string $to, string $label): array
    {
        return ['from' => $from, 'to' => $to, 'label' => $label];
    }
}
