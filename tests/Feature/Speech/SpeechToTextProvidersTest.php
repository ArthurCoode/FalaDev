<?php

use App\Console\Commands\CompareSpeechToText;
use App\Speech\Contracts\SpeechToText;
use App\Speech\DeepgramSpeechToText;
use App\Speech\ElevenLabsSpeechToText;
use App\Speech\Exceptions\TranscriptionFailed;
use App\Speech\OpenAiSpeechToText;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

function sampleAudio(): string
{
    $path = tempnam(sys_get_temp_dir(), 'stt');
    file_put_contents($path, 'fake-audio-bytes');

    return $path;
}

test('openai sends the audio with the model, english and the verbatim prompt', function () {
    Http::fake(['api.openai.com/*' => Http::response(['text' => ' It are O of n. '])]);

    $text = (new OpenAiSpeechToText('key', 'whisper-1'))->transcribe(sampleAudio(), 'audio/webm;codecs=opus');

    expect($text)->toBe('It are O of n.');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.openai.com/v1/audio/transcriptions'
        && $request->hasHeader('Authorization', 'Bearer key')
        && str_contains($request->body(), 'name="model"')
        && str_contains($request->body(), 'whisper-1')
        && str_contains($request->body(), 'filename="answer.webm"')
        && str_contains($request->body(), OpenAiSpeechToText::VERBATIM_PROMPT));
});

test('deepgram keeps filler words and reads the first alternative', function () {
    Http::fake(['api.deepgram.com/*' => Http::response([
        'results' => ['channels' => [['alternatives' => [['transcript' => 'uh I have use a hash map']]]]],
    ])]);

    $text = (new DeepgramSpeechToText('key'))->transcribe(sampleAudio(), 'audio/ogg');

    expect($text)->toBe('uh I have use a hash map');
    Http::assertSent(fn (Request $request) => str_contains($request->url(), 'filler_words=true')
        && str_contains($request->url(), 'model=nova-3')
        && $request->hasHeader('Authorization', 'Token key')
        && $request->hasHeader('Content-Type', 'audio/ogg'));
});

test('scribe asks for a verbatim transcript', function () {
    Http::fake(['api.elevenlabs.io/*' => Http::response(['text' => 'people is happy'])]);

    $text = (new ElevenLabsSpeechToText('key'))->transcribe(sampleAudio(), 'audio/mp4');

    expect($text)->toBe('people is happy');
    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.elevenlabs.io/v1/speech-to-text'
        && $request->hasHeader('xi-api-key', 'key')
        && str_contains($request->body(), 'scribe_v2')
        && str_contains($request->body(), 'name="no_verbatim"'));
});

test('provider errors and missing keys become TranscriptionFailed', function (SpeechToText $stt) {
    Http::fake(['*' => Http::response(['error' => 'nope'], 500)]);

    $stt->transcribe(sampleAudio(), 'audio/webm');
})->with([
    'openai http error' => fn () => new OpenAiSpeechToText('key'),
    'deepgram http error' => fn () => new DeepgramSpeechToText('key'),
    'scribe http error' => fn () => new ElevenLabsSpeechToText('key'),
    'openai without key' => fn () => new OpenAiSpeechToText(''),
])->throws(TranscriptionFailed::class);

test('the STT driver can be switched to a real provider', function () {
    config(['faladev.speech.stt' => 'whisper', 'services.openai.key' => 'key']);

    expect(app(SpeechToText::class))->toBeInstanceOf(OpenAiSpeechToText::class);
});

test('word error rate ignores case and punctuation but counts every word', function () {
    $command = new CompareSpeechToText;

    expect($command->wordErrorRate('It are O of n.', 'it are o of n'))->toBe(0.0)
        ->and($command->wordErrorRate('It are O of n', 'It is O of n'))->toBe(0.2)
        ->and($command->wordErrorRate('uh I think so', 'I think so'))->toBe(0.25);
});

test('the comparison runs every configured provider and saves a report', function () {
    config(['services.openai.key' => 'key', 'services.deepgram.key' => null, 'services.elevenlabs.key' => null]);
    Http::fake(['api.openai.com/*' => Http::response(['text' => 'It is O of n.'])]);

    $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'stt-'.uniqid();
    mkdir($folder);
    file_put_contents("{$folder}/answer1.webm", 'audio');
    file_put_contents("{$folder}/answer1.txt", 'It are O of n.');

    $this->artisan('faladev:compare-stt', ['folder' => $folder])
        ->expectsOutputToContain('Sem chave configurada, ficam de fora: deepgram, scribe.')
        ->assertSuccessful();

    $report = file_get_contents(glob("{$folder}/report-*.md")[0]);
    expect($report)->toContain('| whisper | It is O of n. | 20% |')
        ->and($report)->toContain('**O que foi dito:** It are O of n.');
});

test('the comparison needs recordings', function () {
    $folder = sys_get_temp_dir().DIRECTORY_SEPARATOR.'stt-empty-'.uniqid();
    mkdir($folder);

    $this->artisan('faladev:compare-stt', ['folder' => $folder])->assertFailed();
});
