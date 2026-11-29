<?php

namespace App\Ai;

use Anthropic\Beta\Messages\BetaTextBlock;
use Anthropic\Client;
use Anthropic\Core\Exceptions\APIException;
use App\Ai\Contracts\StructuredModel;
use App\Ai\Exceptions\ModelUnavailable;

/**
 * Claude through the official Anthropic SDK, with structured outputs so the
 * answer always decodes into the requested JSON schema.
 *
 * Server-side fallbacks are on: if a model declines a request, the API runs
 * it again on a fallback model inside the same call. The model that actually
 * answered is reported in StructuredReply::$model.
 */
class AnthropicStructuredModel implements StructuredModel
{
    private const FALLBACK_BETA = 'server-side-fallback-2026-07-01';

    private ?Client $client = null;

    public function __construct(
        private readonly string $apiKey,
        private readonly float $timeoutSeconds,
    ) {}

    public function generate(
        string $model,
        string $system,
        string $prompt,
        array $schema,
        string $effort,
        int $maxTokens,
    ): StructuredReply {
        $startedAt = microtime(true);

        try {
            $message = $this->client()->beta->messages->create(
                maxTokens: $maxTokens,
                messages: [['role' => 'user', 'content' => $prompt]],
                model: $model,
                system: $system,
                outputConfig: [
                    'effort' => $effort,
                    'format' => ['type' => 'json_schema', 'schema' => $schema],
                ],
                fallbacks: 'default',
                betas: [self::FALLBACK_BETA],
                requestOptions: ['timeout' => $this->timeoutSeconds],
            );
        } catch (APIException $e) {
            throw new ModelUnavailable('Claude request failed: '.$e->getMessage(), previous: $e);
        }

        if ($message->stopReason === 'refusal') {
            throw new ModelUnavailable('Claude declined the request ('.($message->stopDetails->category ?? 'no category').').');
        }

        if ($message->stopReason === 'max_tokens') {
            throw new ModelUnavailable('Claude ran out of output tokens before finishing the answer.');
        }

        $text = '';

        foreach ($message->content as $block) {
            if ($block instanceof BetaTextBlock) {
                $text .= $block->text;
            }
        }

        $data = json_decode($text, true);

        if (! is_array($data)) {
            throw new ModelUnavailable('Claude returned an answer that is not a JSON object.');
        }

        return new StructuredReply(
            data: $data,
            model: $message->model,
            inputTokens: $message->usage->inputTokens,
            outputTokens: $message->usage->outputTokens,
            durationMs: (int) round((microtime(true) - $startedAt) * 1000),
        );
    }

    private function client(): Client
    {
        if ($this->apiKey === '') {
            throw new ModelUnavailable('ANTHROPIC_API_KEY is not set.');
        }

        return $this->client ??= new Client(apiKey: $this->apiKey);
    }
}
