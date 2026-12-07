<?php

namespace App\Services\Copilot;

class DisabledInvestigationCopilot implements InvestigationCopilotProvider
{
    public function draftSummary(array $minimizedCaseContext): string
    {
        throw new CopilotUnavailableException('No investigation copilot provider is configured.');
    }

    public function key(): string { return 'disabled'; }

    public function version(): ?string { return null; }

    public function isReady(): bool { return false; }

    public function readinessStatement(): string
    {
        return 'No investigation copilot provider is configured.';
    }

    public function dataUseStatement(): string
    {
        return 'No case data is sent to an AI provider. Configure and approve a provider and data handling terms before enabling generation.';
    }

    public function requiredContextFields(): array { return []; }
}
