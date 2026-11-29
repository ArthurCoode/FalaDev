<?php

namespace App\Speech;

use App\Speech\Contracts\SpeechToText;
use InvalidArgumentException;

/**
 * Builds a transcription provider by name. Used by the app binding
 * (FALADEV_STT_DRIVER) and by `php artisan faladev:compare-stt`, so the
 * comparison runs exactly the code the app would use.
 */
class SpeechToTextFactory
{
    /** Providers that call a real API, in the order the comparison shows them. */
    public const REAL = ['whisper', 'gpt-4o-transcribe', 'gpt-4o-mini-transcribe', 'deepgram', 'scribe'];

    public function make(string $driver): SpeechToText
    {
        $openAi = fn (string $model) => new OpenAiSpeechToText(
            apiKey: (string) config('services.openai.key'),
            model: $model,
        );

        return match ($driver) {
            'fake' => new FakeSpeechToText,
            'whisper' => $openAi('whisper-1'),
            'gpt-4o-transcribe' => $openAi('gpt-4o-transcribe'),
            'gpt-4o-mini-transcribe' => $openAi('gpt-4o-mini-transcribe'),
            'deepgram' => new DeepgramSpeechToText(
                apiKey: (string) config('services.deepgram.key'),
                model: (string) config('services.deepgram.model'),
            ),
            'scribe' => new ElevenLabsSpeechToText(
                apiKey: (string) config('services.elevenlabs.key'),
                model: (string) config('services.elevenlabs.stt_model_id'),
                baseUrl: (string) config('services.elevenlabs.base_url'),
            ),
            default => throw new InvalidArgumentException("Unsupported STT driver: {$driver}"),
        };
    }

    /**
     * Whether the key this provider needs is configured.
     */
    public function isConfigured(string $driver): bool
    {
        return match ($driver) {
            'whisper', 'gpt-4o-transcribe', 'gpt-4o-mini-transcribe' => filled(config('services.openai.key')),
            'deepgram' => filled(config('services.deepgram.key')),
            'scribe' => filled(config('services.elevenlabs.key')),
            default => true,
        };
    }
}
