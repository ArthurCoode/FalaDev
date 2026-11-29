<?php

namespace App\Interview;

final readonly class NextQuestion
{
    /**
     * @param  array<string, mixed>  $metadata  Operational data saved with the turn (model, tokens, latency); never text.
     */
    public function __construct(
        public string $text,
        public bool $isFollowUp = false,
        public array $metadata = [],
    ) {}
}
