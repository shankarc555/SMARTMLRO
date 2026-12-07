<?php

namespace App\Services\Screening;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class OpenSanctionsScreeningProvider implements ScreeningProvider
{
    private const SANCTIONS_TOPICS = ['sanction', 'sanction.linked', 'debarment'];
    private const PEP_TOPICS = ['role.pep', 'role.rca'];

    public function key(): string
    {
        return 'opensanctions';
    }

    public function label(): string
    {
        return 'OpenSanctions Screening API';
    }

    public function version(): ?string
    {
        return 'match-default-v3';
    }

    public function isReady(): bool
    {
        $apiKey = trim((string) config('screening.opensanctions.api_key', ''));
        $baseUrl = (string) config('screening.opensanctions.base_url', '');
        $parts = parse_url($baseUrl);

        return $apiKey !== ''
            && is_array($parts)
            && ($parts['scheme'] ?? null) === 'https'
            && !empty($parts['host'])
            && (float) config('screening.opensanctions.threshold', 0) > 0
            && (float) config('screening.opensanctions.threshold', 0) <= 1
            && (int) config('screening.opensanctions.limit', 0) >= 1
            && (int) config('screening.opensanctions.limit', 0) <= 100;
    }

    public function readinessStatement(): string
    {
        if (trim((string) config('screening.opensanctions.api_key', '')) === '') {
            return 'Setup required: set OPEN_SANCTIONS_API_KEY in the local environment. Do not paste or commit the key.';
        }

        if (!$this->isReady()) {
            return 'Setup required: the base URL, threshold, or result limit is invalid. Use an HTTPS API base URL, a threshold from 0 to 1, and a result limit from 1 to 100.';
        }

        $remaining = [];
        if (!config('screening.external_data_approved')) {
            $remaining[] = 'the application-wide transfer gate is disabled';
        }
        $remaining[] = 'organization MLRO consent for this provider and scope';

        return 'API key and HTTPS endpoint are configured. Review the applicable provider terms and complete ' . implode(' and ', $remaining) . ' before a screening request can be sent.';
    }

    public function scopeStatement(): string
    {
        return 'OpenSanctions hosted Screening API, /match/default. The sanctions workflow queries the OpenSanctions sanction, sanction.linked, and debarment risk topics; the PEP workflow queries role.pep and role.rca. This adapter does not offer an adverse-media workflow because the reviewed OpenSanctions API documentation does not define one. Individual screening uses separately recorded given, middle, and family name fields when available, or the legal name otherwise. Each selected category first uses one query with available identity details. If that returns no candidates, one additional name-only fallback query may be sent (up to two metered queries per selected category). Fallback candidates are labelled and require manual comparison of other identity attributes. Returned API candidates are potential matches, not findings or clearance decisions. OpenSanctions commercial use requires the applicable API license/terms and API key. The configured base URL is ' . rtrim((string) config('screening.opensanctions.base_url'), '/') . '.';
    }

    public function supportedCategories(): array
    {
        return ['sanctions', 'pep'];
    }

    public function requiredSubjectFields(): array
    {
        return [
            'name',
            'customer_type',
            'given_name',
            'middle_name',
            'family_name',
            'nationality',
            'country_of_incorporation',
            'date_of_birth',
            'incorporation_date',
        ];
    }

    public function screen(ScreeningSubject $subject, array $categories): ScreeningResponse
    {
        if (!config('screening.external_data_approved')) {
            throw new RuntimeException('The application-wide screening transfer gate is disabled.');
        }
        if (!$this->isReady()) {
            throw new RuntimeException('OpenSanctions adapter setup is incomplete.');
        }

        $normalized = [];
        foreach (array_values(array_unique($categories)) as $category) {
            $topics = match ($category) {
                'sanctions' => self::SANCTIONS_TOPICS,
                'pep' => self::PEP_TOPICS,
                default => throw new RuntimeException('The selected workflow category is not supported by OpenSanctions.'),
            };

            [$results, $usedFallback] = $this->matchCategory($subject, $category, $topics);
            foreach ($results as $result) {
                $normalized[] = $this->normalizeCandidate($result, $category, $usedFallback);
            }
        }

        return new ScreeningResponse($normalized);
    }

    private function matchCategory(ScreeningSubject $subject, string $category, array $topics): array
    {
        $results = $this->requestMatches($this->buildQuery($subject), $topics);
        if ($results !== []) {
            return [$results, false];
        }

        $fallbackQuery = $this->buildNameOnlyQuery($subject);
        if ($fallbackQuery === $this->buildQuery($subject)) {
            return [[], false];
        }

        return [$this->requestMatches($fallbackQuery, $topics), true];
    }

    private function requestMatches(array $query, array $topics): array
    {
        $queryParts = array_map(fn (string $topic): string => 'topics=' . rawurlencode($topic), $topics);
        $queryParts[] = 'algorithm=' . rawurlencode((string) config('screening.opensanctions.algorithm', 'best'));
        $queryParts[] = 'threshold=' . rawurlencode((string) config('screening.opensanctions.threshold', 0.7));
        $queryParts[] = 'limit=' . rawurlencode((string) config('screening.opensanctions.limit', 5));
        $url = rtrim((string) config('screening.opensanctions.base_url'), '/')
            . '/match/default?' . implode('&', $queryParts);

        $response = Http::acceptJson()
            ->withHeaders(['Authorization' => 'ApiKey ' . config('screening.opensanctions.api_key')])
            ->connectTimeout((int) config('screening.opensanctions.connect_timeout', 5))
            ->timeout((int) config('screening.opensanctions.timeout', 20))
            ->post($url, ['queries' => ['q' => $query]]);

        if (!$response->successful()) {
            throw new RuntimeException('OpenSanctions returned a non-successful response.');
        }

        $payload = $response->json();
        $queryResponse = data_get($payload, 'responses.q');
        if (!is_array($queryResponse)
            || (int) ($queryResponse['status'] ?? 0) !== 200
            || !is_array($queryResponse['results'] ?? null)) {
            throw new RuntimeException('OpenSanctions returned an invalid match response.');
        }

        return $queryResponse['results'];
    }

    private function buildQuery(ScreeningSubject $subject): array
    {
        $properties = ['name' => [$subject->name]];

        if ($subject->customerType === 'individual') {
            $nameParts = array_filter([
                'firstName' => $subject->givenName,
                'middleName' => $subject->middleName,
                'lastName' => $subject->familyName,
            ], fn (?string $value): bool => is_string($value) && trim($value) !== '');
            if ($nameParts !== []) {
                unset($properties['name']);
                $properties = array_merge($properties, array_map(
                    static fn (string $value): array => [trim($value)],
                    $nameParts
                ));
            }
            if ($subject->dateOfBirth) {
                $properties['birthDate'] = [$subject->dateOfBirth];
            }
            if ($subject->nationality) {
                $properties['nationality'] = [$subject->nationality];
            }
            return ['schema' => 'Person', 'properties' => $properties];
        }

        if ($subject->customerType === 'corporate' && $subject->countryOfIncorporation) {
            $properties['jurisdiction'] = [$subject->countryOfIncorporation];
        }
        if ($subject->customerType === 'corporate' && $subject->incorporationDate) {
            $properties['incorporationDate'] = [$subject->incorporationDate];
        }

        return ['schema' => 'Company', 'properties' => $properties];
    }

    private function buildNameOnlyQuery(ScreeningSubject $subject): array
    {
        if ($subject->customerType === 'individual') {
            $nameParts = array_filter([
                'firstName' => $subject->givenName,
                'middleName' => $subject->middleName,
                'lastName' => $subject->familyName,
            ], fn (?string $value): bool => is_string($value) && trim($value) !== '');
            if ($nameParts !== []) {
                return [
                    'schema' => 'Person',
                    'properties' => array_map(static fn (string $value): array => [trim($value)], $nameParts),
                ];
            }
        }

        return [
            'schema' => $subject->customerType === 'individual' ? 'Person' : 'Company',
            'properties' => ['name' => [$subject->name]],
        ];
    }

    private function normalizeCandidate(array $result, string $category, bool $usedFallback): array
    {
        $candidateName = $result['caption'] ?? null;
        $recordId = $result['id'] ?? null;
        if (!is_string($candidateName) || trim($candidateName) === '' || !is_string($recordId) || trim($recordId) === '') {
            throw new RuntimeException('OpenSanctions returned a candidate without its required record identity fields.');
        }

        $datasets = is_array($result['datasets'] ?? null) ? array_values(array_filter($result['datasets'], 'is_string')) : [];
        $datasetLabel = implode(', ', array_slice($datasets, 0, 8));
        if (count($datasets) > 8) {
            $datasetLabel .= ' and ' . (count($datasets) - 8) . ' more';
        }
        $sourceName = 'OpenSanctions' . ($datasetLabel !== '' ? ': ' . $datasetLabel : '');

        $properties = is_array($result['properties'] ?? null) ? $result['properties'] : [];
        $topics = $this->stringValues($properties['topics'] ?? []);
        $programs = $this->stringValues($properties['programId'] ?? []);
        $summaryParts = [];
        if ($topics !== []) {
            $summaryParts[] = 'OpenSanctions risk topics: ' . implode(', ', $topics);
        }
        if ($programs !== []) {
            $summaryParts[] = 'Program IDs: ' . implode(', ', $programs);
        }
        if ($datasets !== []) {
            $summaryParts[] = 'Datasets: ' . implode(', ', array_slice($datasets, 0, 20));
        }
        if ($usedFallback) {
            $summaryParts[] = 'Found by name-only fallback after the detailed query returned no candidates; compare date of birth, nationality, and other identity details during human review.';
        }

        $score = $result['score'] ?? null;
        if ($score !== null && (!is_numeric($score) || (float) $score < 0 || (float) $score > 1)) {
            throw new RuntimeException('OpenSanctions returned an invalid match score.');
        }

        return [
            'category' => $category,
            'candidate_name' => trim($candidateName),
            'source_name' => mb_substr($sourceName, 0, 255),
            'source_record_reference' => trim($recordId),
            'match_type' => 'OpenSanctions API / ' . (string) config('screening.opensanctions.algorithm', 'best') . ($usedFallback ? ' / name-only fallback' : ''),
            'match_score' => $score === null ? null : round((float) $score * 100, 2),
            'evidence_summary' => $summaryParts === [] ? null : mb_substr(implode('; ', $summaryParts), 0, 10000),
            'source_as_of' => null,
        ];
    }

    private function stringValues(mixed $values): array
    {
        if (!is_array($values)) {
            return [];
        }

        return array_values(array_unique(array_filter($values, fn ($value): bool => is_string($value) && trim($value) !== '')));
    }
}
