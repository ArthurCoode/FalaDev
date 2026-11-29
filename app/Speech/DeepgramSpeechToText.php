<?php

namespace App\Speech;

use App\Speech\Contracts\SpeechToText;
use App\Speech\Exceptions\TranscriptionFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Deepgram pre-recorded transcription (Nova). filler_words keeps "uh"/"um",
 * which Deepgram strips by default; smart_format is left off so numbers and
 * words stay as spoken.
 */
class DeepgramSpeechToText implements SpeechToText
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'nova-3',
        private readonly string $baseUrl = 'https://api.deepgram.com',
        private readonly int $timeoutSeconds = 30,
    ) {}

    public function transcribe(string $path, string $mimeType): string
    {
        if ($this->apiKey === '') {
            throw new TranscriptionFailed('DEEPGRAM_API_KEY is not set.');
        }

        $query = http_build_query([
            'model' => $this->model,
            'language' => 'en',
            'filler_words' => 'true',
            'punctuate' => 'true',
        ]);

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withHeaders(['Authorization' => "Token {$this->apiKey}"])
                ->timeout($this->timeoutSeconds)
                ->withBody((string) file_get_contents($path), explode(';', $mimeType)[0])
                ->post("/v1/listen?{$query}");
        } catch (ConnectionException $e) {
            throw new TranscriptionFailed('Deepgram could not be reached.', previous: $e);
        }

        if ($response->failed()) {
            throw new TranscriptionFailed("Deepgram transcription failed with HTTP {$response->status()}.");
        }

        return trim((string) $response->json('results.channels.0.alternatives.0.transcript'));
    }
}
