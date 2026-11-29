<?php

namespace App\Ai\Contracts;

use App\Ai\Exceptions\ModelUnavailable;
use App\Ai\StructuredReply;

/**
 * One request to a language model whose answer must follow a JSON schema.
 * The interviewer and the evaluator only depend on this, so tests swap in a
 * fake and never call the provider.
 */
interface StructuredModel
{
    /**
     * @param  array<string, mixed>  $schema  JSON schema of the answer.
     * @param  'low'|'medium'|'high'  $effort  How much the model may think.
     *
     * @throws ModelUnavailable
     */
    public function generate(
        string $model,
        string $system,
        string $prompt,
        array $schema,
        string $effort,
        int $maxTokens,
    ): StructuredReply;
}
