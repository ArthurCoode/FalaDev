<?php

namespace App\Ai;

final readonly class StructuredReply
{
    /**
     * @param  array<string, mixed>  $data  The decoded answer.
     * @param  string  $model  The model that actually answered (a fallback may have served it).
     */
    public function __construct(
        public array $data,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public int $durationMs,
    ) {}

    /**
     * Operational metadata only: never prompt or answer text.
     *
     * @return array{model: string, input_tokens: int, output_tokens: int, duration_ms: int}
     */
    public function usage(): array
    {
        return [
            'model' => $this->model,
            'input_tokens' => $this->inputTokens,
            'output_tokens' => $this->outputTokens,
            'duration_ms' => $this->durationMs,
        ];
    }
}
