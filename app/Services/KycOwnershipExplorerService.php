<?php

namespace App\Services;

use App\Models\KycCustomer;
use App\Models\KycOwnershipRelationship;

final class KycOwnershipExplorerService
{
    private const MAX_DEPTH = 7;
    private const MAX_NODES = 80;
    private const NODE_WIDTH = 198;
    private const NODE_HEIGHT = 72;
    private const COLUMN_GAP = 240;
    private const ROW_GAP = 112;

    /** Build a bounded graph from active links owned by one tenant's selected company. */
    public function build(KycCustomer $root, int $organizationId, array $verifiedInterests = []): array
    {
        $interestByCustomer = [];
        foreach ($verifiedInterests as $interest) {
            $interestByCustomer[(int) $interest['customer']->id] = (float) $interest['percentage'];
        }

        $nodeData = [
            (int) $root->id => $this->node($root, 0, $interestByCustomer),
        ];
        $frontier = [(int) $root->id];
        $expanded = [];
        $edges = [];
        $truncated = false;

        for ($depth = 0; $frontier !== [] && $depth < self::MAX_DEPTH; $depth++) {
            $links = KycOwnershipRelationship::with('ownerCustomer')
                ->where('organization_id', $organizationId)
                ->whereHas('ownerCustomer', fn ($query) => $query->where('organization_id', $organizationId))
                ->where('status', 'active')
                ->whereIn('owned_customer_id', $frontier)
                ->orderBy('id')
                ->get();
            $next = [];

            foreach ($links as $link) {
                $owner = $link->ownerCustomer;
                if (!$owner) continue;
                $ownerId = (int) $owner->id;
                $ownedId = (int) $link->owned_customer_id;
                if (!isset($nodeData[$ownerId])) {
                    if (count($nodeData) >= self::MAX_NODES) {
                        $truncated = true;
                        continue;
                    }
                    $nodeData[$ownerId] = $this->node($owner, $depth + 1, $interestByCustomer);
                }

                $edges[$link->id] = [
                    'id' => (int) $link->id,
                    'owner_id' => $ownerId,
                    'owned_id' => $ownedId,
                    'relationship_type' => (string) $link->relationship_type,
                    'ownership_percentage' => $link->ownership_percentage === null ? null : (float) $link->ownership_percentage,
                    'verification_status' => (string) $link->verification_status,
                    'evidence_attached' => $link->evidence_document_id !== null,
                    'depth' => $depth,
                ];

                if ($owner->customer_type === 'corporate' && !isset($expanded[$ownerId])) {
                    $next[] = $ownerId;
                }
            }

            foreach ($frontier as $id) $expanded[$id] = true;
            $frontier = array_values(array_unique(array_filter($next, fn (int $id): bool => !isset($expanded[$id]))));
        }

        if ($frontier !== []) $truncated = true;

        $nodes = array_values($nodeData);
        $nodesByDepth = [];
        foreach ($nodes as $node) $nodesByDepth[$node['depth']][] = $node;
        $maxDepth = $nodesByDepth ? max(array_keys($nodesByDepth)) : 0;
        $tallestColumn = max(array_map('count', $nodesByDepth ?: [[null]]));
        $height = max(170, ($tallestColumn * self::ROW_GAP) + 70);
        $width = 220 + ($maxDepth * self::COLUMN_GAP);
        $positions = [];

        foreach ($nodesByDepth as $depth => $levelNodes) {
            usort($levelNodes, fn (array $a, array $b): int => strcasecmp($a['name'], $b['name']));
            foreach ($levelNodes as $index => $node) {
                $positions[$node['id']] = [
                    'x' => 112 + ((int) $depth * self::COLUMN_GAP),
                    'y' => 38 + ($index * self::ROW_GAP),
                ];
            }
        }

        foreach ($edges as &$edge) {
            $ownedPosition = $positions[$edge['owned_id']] ?? null;
            $ownerPosition = $positions[$edge['owner_id']] ?? null;
            if (!$ownerPosition || !$ownedPosition) {
                $edge['_visible'] = false;
                continue;
            }
            $startX = $ownedPosition['x'] + (self::NODE_WIDTH / 2);
            $startY = $ownedPosition['y'] + (self::NODE_HEIGHT / 2);
            $endX = $ownerPosition['x'] - (self::NODE_WIDTH / 2);
            $endY = $ownerPosition['y'] + (self::NODE_HEIGHT / 2);
            $curve = max(42, abs($startX - $endX) * .35);
            $edge['path'] = sprintf('M %.1f %.1f C %.1f %.1f, %.1f %.1f, %.1f %.1f', $startX, $startY, $startX - $curve, $startY, $endX + $curve, $endY, $endX, $endY);
            $edge['label_x'] = ($startX + $endX) / 2;
            $edge['label_y'] = ($startY + $endY) / 2 - 7;
        }
        unset($edge);

        $edges = array_filter($edges, fn (array $edge): bool => !empty($edge['path']));

        foreach ($nodes as &$node) {
            $position = $positions[$node['id']];
            $node['x'] = $position['x'] - (self::NODE_WIDTH / 2);
            $node['y'] = $position['y'] - (self::NODE_HEIGHT / 2);
        }
        unset($node);

        return [
            'nodes' => $nodes,
            'edges' => array_values($edges),
            'width' => max(440, $width),
            'height' => $height,
            'root_id' => (int) $root->id,
            'truncated' => $truncated,
            'limits' => ['max_depth' => self::MAX_DEPTH, 'max_nodes' => self::MAX_NODES],
        ];
    }

    private function node(KycCustomer $customer, int $depth, array $verifiedInterests): array
    {
        return [
            'id' => (int) $customer->id,
            'name' => (string) $customer->legal_name,
            'reference' => (string) $customer->customer_reference,
            'type' => (string) $customer->customer_type,
            'depth' => $depth,
            'kyc_status' => (string) $customer->kyc_status,
            'verified_indirect_interest' => $verifiedInterests[(int) $customer->id] ?? null,
        ];
    }
}
