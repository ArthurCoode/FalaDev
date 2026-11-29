<?php

namespace App\Speech;

use App\Speech\Contracts\SpeechToText;
use App\Speech\Exceptions\TranscriptionFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * OpenAI transcription: Whisper (whisper-1) or the gpt-4o-transcribe family.
 *
 * FalaDev needs a literal transcript, mistakes included, because the English
 * feedback depends on them. These models tend to tidy speech up; a prompt
 * written in that literal style nudges them to keep fillers and errors.
 */
class OpenAiSpeechToText implements SpeechToText
{
    public const VERBATIM_PROMPT = "Umm, so, I think the, uh... the complexity it are O of n. I have use a hash map because, like, it's more fast.";

    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'whisper-1',
        private readonly string $baseUrl = 'https://api.openai.com',
        private readonly int $timeoutSeconds = 30,
    ) {}

    public function transcribe(string $path, string $mimeType): string
    {
        if ($this->apiKey === '') {
            throw new TranscriptionFailed('OPENAI_API_KEY is not set.');
        }

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withToken($this->apiKey)
                ->timeout($this->timeoutSeconds)
                ->attach('file', (string) file_get_contents($path), AudioFile::name($mimeType))
                ->post('/v1/audio/transcriptions', [
                    'model' => $this->model,
                    'language' => 'en',
                    'prompt' => self::VERBATIM_PROMPT,
                    'response_format' => 'json',
                    'temperature' => 0,
                ]);
        } catch (ConnectionException $e) {
            throw new TranscriptionFailed('OpenAI could not be reached.', previous: $e);
        }

        if ($response->failed()) {
            throw new TranscriptionFailed("OpenAI transcription failed with HTTP {$response->status()}.");
        }

        return trim((string) $response->json('text'));
    }
}
