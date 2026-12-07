<?php

namespace App\Services\Screening;

final readonly class ScreeningResponse
{
    /**
     * @param array<int, array<string, mixed>> $candidates
     */
    public function __construct(
        public array $candidates,
        public ?string $providerRunReference = null,
    ) {
    }
}
