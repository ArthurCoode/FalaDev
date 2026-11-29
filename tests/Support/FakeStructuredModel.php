<?php

namespace Tests\Support;

use App\Ai\Contracts\StructuredModel;
use App\Ai\Exceptions\ModelUnavailable;
use App\Ai\StructuredReply;

/**
 * Stands in for Claude in tests: answers from a queue and records every
 * request, so tests can check what was asked without calling the API.
 */
class FakeStructuredModel implements StructuredModel
{
    /** @var list<array<string, mixed>|ModelUnavailable> */
    private array $replies = [];

    /** @var list<array{model: string, system: string, prompt: string, schema: array<string, mixed>, effort: string}> */
    public array $requests = [];

    /**
     * @param  array<string, mixed>|ModelUnavailable  ...$replies
     */
    public function reply(array|ModelUnavailable ...$replies): static
    {
        array_push($this->replies, ...$replies);

        return $this;
    }

    public function generate(string $model, string $system, string $prompt, array $schema, string $effort, int $maxTokens): StructuredReply
    {
        $this->requests[] = compact('model', 'system', 'prompt', 'schema', 'effort');
        $next = array_shift($this->replies) ?? throw new \LogicException('No fake reply queued.');

        if ($next instanceof ModelUnavailable) {
            throw $next;
        }

        return new StructuredReply($next, $model, inputTokens: 1000, outputTokens: 200, durationMs: 1500);
    }
}
