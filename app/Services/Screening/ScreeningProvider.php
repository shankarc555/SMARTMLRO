<?php

namespace App\Services\Screening;

interface ScreeningProvider
{
    /** Metadata/declaration methods must be local and side-effect free. */
    public function key(): string;

    public function label(): string;

    public function version(): ?string;

    /** Whether operational credentials and adapter settings are present. */
    public function isReady(): bool;

    /** A non-sensitive setup status for administrators; must not include secrets. */
    public function readinessStatement(): string;

    /** Provider-supplied statement about its data scope and limitations. */
    public function scopeStatement(): string;

    /**
     * Workflow categories the adapter accepts, declared by that adapter.
     * This is not, by itself, a claim about underlying data coverage.
     * @return array<int, string>
     */
    public function supportedCategories(): array;

    /**
     * Identity fields this adapter needs for a screening request. Only fields
     * declared here are supplied to the adapter.
     * @return array<int, string>
     */
    public function requiredSubjectFields(): array;

    /**
     * Return candidate records with category, candidate_name, and source_name.
     * source_record_reference, match_type, match_score, evidence_summary, and
     * source_as_of are optional nullable fields and are validated by the caller.
     *
     * @param array<int, string> $categories Selected supported workflow categories.
     * @return ScreeningResponse Candidate records plus an optional opaque provider request reference.
     * This is the only method that may contact a provider; it runs after tenant consent is checked.
     */
    public function screen(ScreeningSubject $subject, array $categories): ScreeningResponse;
}
