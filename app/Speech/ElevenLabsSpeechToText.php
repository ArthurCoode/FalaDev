<?php

namespace App\Speech;

use App\Speech\Contracts\SpeechToText;
use App\Speech\Exceptions\TranscriptionFailed;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * ElevenLabs Scribe. no_verbatim=false keeps fillers and false starts, and
 * audio event tags are off so the transcript holds only what was said.
 */
class ElevenLabsSpeechToText implements SpeechToText
{
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = 'scribe_v2',
        private readonly string $baseUrl = 'https://api.elevenlabs.io',
        private readonly int $timeoutSeconds = 30,
    ) {}

    public function transcribe(string $path, string $mimeType): string
    {
        if ($this->apiKey === '') {
            throw new TranscriptionFailed('ELEVENLABS_API_KEY is not set.');
        }

        try {
            $response = Http::baseUrl($this->baseUrl)
                ->withHeaders(['xi-api-key' => $this->apiKey])
                ->timeout($this->timeoutSeconds)
                ->attach('file', (string) file_get_contents($path), AudioFile::name($mimeType))
                ->post('/v1/speech-to-text', [
                    'model_id' => $this->model,
                    'language_code' => 'en',
                    'no_verbatim' => 'false',
                    'tag_audio_events' => 'false',
                ]);
        } catch (ConnectionException $e) {
            throw new TranscriptionFailed('ElevenLabs could not be reached.', previous: $e);
        }

        if ($response->failed()) {
            throw new TranscriptionFailed("ElevenLabs transcription failed with HTTP {$response->status()}.");
        }

        return trim((string) $response->json('text'));
    }
}
