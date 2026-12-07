<?php

namespace App\Services\Screening;

/**
 * A local workflow demonstration only. The fixture names below are fictional;
 * this class is not a sanctions, PEP, or adverse-media data source.
 */
class SyntheticScreeningProvider implements ScreeningProvider
{
    private const FIXTURES = [
        [
            'category' => 'sanctions',
            'name' => 'SYNTHETIC TEST SUBJECT ALPHA',
            'reference' => 'SYN-DEMO-SAN-001',
        ],
        [
            'category' => 'pep',
            'name' => 'SYNTHETIC TEST SUBJECT BRAVO',
            'reference' => 'SYN-DEMO-PEP-001',
        ],
        [
            'category' => 'adverse_media',
            'name' => 'SYNTHETIC TEST SUBJECT CHARLIE',
            'reference' => 'SYN-DEMO-MEDIA-001',
        ],
    ];

    public function key(): string
    {
        return 'synthetic_demo';
    }

    public function label(): string
    {
        return 'Synthetic local demonstration';
    }

    public function version(): ?string
    {
        return 'fictional-fixtures-v1';
    }

    public function isReady(): bool
    {
        return true;
    }

    public function readinessStatement(): string
    {
        return 'Ready for fictional local workflow demonstrations only; no real screening coverage.';
    }

    public function scopeStatement(): string
    {
        return 'Synthetic development fixtures only. No real sanctions lists, PEP data, adverse-media sources, or production coverage. Do not use for customer compliance decisions.';
    }

    public function supportedCategories(): array
    {
        return ['sanctions', 'pep', 'adverse_media'];
    }

    public function requiredSubjectFields(): array
    {
        return ['name'];
    }

    public function screen(ScreeningSubject $subject, array $categories): ScreeningResponse
    {
        $subjectName = $this->normalize($subject->name);
        $matches = [];

        foreach (self::FIXTURES as $fixture) {
            if (!in_array($fixture['category'], $categories, true)
                || $subjectName !== $this->normalize($fixture['name'])) {
                continue;
            }

            $matches[] = [
                'category' => $fixture['category'],
                'candidate_name' => $fixture['name'],
                'source_name' => 'Synthetic fictional fixture set',
                'source_record_reference' => $fixture['reference'],
                'match_type' => 'exact_name_demo_only',
                'match_score' => null,
                'evidence_summary' => 'Fictional record included only to demonstrate the review workflow.',
                'source_as_of' => null,
            ];
        }

        return new ScreeningResponse($matches);
    }

    private function normalize(string $name): string
    {
        return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $name)));
    }
}
