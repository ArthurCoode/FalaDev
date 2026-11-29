<?php

namespace App\Interview;

final readonly class Hint
{
    /**
     * @param  array<string, mixed>  $metadata  Operational data (model, tokens, latency); never text.
     */
    public function __construct(
        public string $text,
        public array $metadata = [],
    ) {}
}
