<?php

namespace App\Services\Copilot;

interface InvestigationCopilotProvider
{
    /** Return a proposed summary; may contact a provider only after tenant consent and never make a compliance decision. */
    public function draftSummary(array $minimizedCaseContext): string;

    /** Metadata/declaration methods must be local and side-effect free. */
    public function key(): string;

    public function version(): ?string;

    /** Whether provider credentials and settings are present; must not make a network request. */
    public function isReady(): bool;

    /** Non-sensitive setup guidance for administrators. */
    public function readinessStatement(): string;

    public function dataUseStatement(): string;

    /** Context fields this adapter requires, using the documented dotted paths. */
    public function requiredContextFields(): array;
}
