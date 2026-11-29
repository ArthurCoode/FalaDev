<?php

namespace App\Console\Commands;

use App\Speech\Exceptions\TranscriptionFailed;
use App\Speech\SpeechToTextFactory;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Sends the same recordings to every STT provider with a configured key and
 * compares the results, to choose the one that keeps the speaker's
 * mistakes (FalaDev needs a literal transcript for its English feedback).
 *
 * Put the recordings in a folder. Next to each one, an optional .txt with
 * exactly what was said (mistakes included) gives a word error rate (WER):
 * lower means closer to what was really said.
 */
#[Signature('faladev:compare-stt {folder? : Pasta com as gravações (padrão: storage/app/stt-samples)} {--only=* : Só estes provedores (whisper, gpt-4o-transcribe, gpt-4o-mini-transcribe, deepgram, scribe)}')]
#[Description('Compara provedores de transcrição com as mesmas gravações')]
class CompareSpeechToText extends Command
{
    private const AUDIO_TYPES = [
        'webm' => 'audio/webm', 'ogg' => 'audio/ogg', 'mp3' => 'audio/mpeg',
        'm4a' => 'audio/mp4', 'mp4' => 'audio/mp4', 'wav' => 'audio/wav', 'flac' => 'audio/flac',
    ];

    public function handle(SpeechToTextFactory $factory): int
    {
        $folder = (string) ($this->argument('folder') ?? storage_path('app/stt-samples'));
        $files = collect(glob(rtrim($folder, '/\\').DIRECTORY_SEPARATOR.'*') ?: [])
            ->filter(fn (string $path) => isset(self::AUDIO_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))]))
            ->sort()
            ->values();

        if ($files->isEmpty()) {
            $this->error("Nenhuma gravação em {$folder}. Formatos aceitos: ".implode(', ', array_keys(self::AUDIO_TYPES)).'.');

            return self::FAILURE;
        }

        $only = $this->option('only');
        $providers = collect(SpeechToTextFactory::REAL)
            ->filter(fn (string $p) => $only === [] || in_array($p, $only, true));
        $skipped = $providers->reject(fn (string $p) => $factory->isConfigured($p));
        $providers = $providers->filter(fn (string $p) => $factory->isConfigured($p))->values();

        if ($skipped->isNotEmpty()) {
            $this->warn('Sem chave configurada, ficam de fora: '.$skipped->implode(', ').'.');
        }

        if ($providers->isEmpty()) {
            $this->error('Nenhum provedor com chave configurada (OPENAI_API_KEY, DEEPGRAM_API_KEY, ELEVENLABS_API_KEY).');

            return self::FAILURE;
        }

        $report = ['# Comparação de transcrição', '', 'Gerado em '.now()->format('Y-m-d H:i').'.', ''];
        $wers = array_fill_keys($providers->all(), []);
        $times = array_fill_keys($providers->all(), []);
        $failures = array_fill_keys($providers->all(), 0);

        foreach ($files as $path) {
            $name = basename($path);
            $reference = $this->reference($path);
            $this->newLine();
            $this->line("<info>{$name}</info>".($reference !== null ? "\n  dito:  {$reference}" : ''));
            $report[] = "## {$name}";
            $report[] = '';

            if ($reference !== null) {
                $report[] = "**O que foi dito:** {$reference}";
                $report[] = '';
            }

            $report[] = '| Provedor | Transcrição | WER | Tempo |';
            $report[] = '|---|---|---|---|';

            foreach ($providers as $provider) {
                $startedAt = microtime(true);

                try {
                    $text = $factory->make($provider)->transcribe($path, self::AUDIO_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))]);
                } catch (TranscriptionFailed $e) {
                    $failures[$provider]++;
                    $this->line("  {$provider}: <error>falhou</error> ({$e->getMessage()})");
                    $report[] = "| {$provider} | falhou: {$e->getMessage()} | | |";

                    continue;
                }

                $ms = (int) round((microtime(true) - $startedAt) * 1000);
                $wer = $reference !== null ? $this->wordErrorRate($reference, $text) : null;
                $times[$provider][] = $ms;

                if ($wer !== null) {
                    $wers[$provider][] = $wer;
                }

                $werLabel = $wer !== null ? sprintf('%.0f%%', $wer * 100) : '—';
                $this->line(sprintf('  %-22s %s  <comment>(WER %s, %d ms)</comment>', $provider.':', $text, $werLabel, $ms));
                $report[] = '| '.$provider.' | '.str_replace('|', '\|', $text)." | {$werLabel} | {$ms} ms |";
            }

            $report[] = '';
        }

        $this->newLine();
        $summary = $providers->map(fn (string $p) => [
            $p,
            $wers[$p] === [] ? '—' : sprintf('%.1f%%', array_sum($wers[$p]) / count($wers[$p]) * 100),
            $times[$p] === [] ? '—' : (int) round(array_sum($times[$p]) / count($times[$p])).' ms',
            $failures[$p],
        ])->all();
        $this->table(['Provedor', 'WER médio', 'Tempo médio', 'Falhas'], $summary);

        $report[] = '## Resumo';
        $report[] = '';
        $report[] = '| Provedor | WER médio | Tempo médio | Falhas |';
        $report[] = '|---|---|---|---|';

        foreach ($summary as [$provider, $wer, $ms, $failures]) {
            $report[] = "| {$provider} | {$wer} | {$ms} | {$failures} |";
        }

        $file = rtrim($folder, '/\\').DIRECTORY_SEPARATOR.'report-'.now()->format('Ymd-His').'.md';
        file_put_contents($file, implode("\n", $report)."\n");
        $this->info("Relatório salvo em {$file}");

        return self::SUCCESS;
    }

    private function reference(string $audioPath): ?string
    {
        $txt = preg_replace('/\.[^.]+$/', '.txt', $audioPath);

        return is_string($txt) && is_file($txt) ? trim((string) file_get_contents($txt)) : null;
    }

    /**
     * Word-level edit distance divided by the reference length. Case and
     * punctuation are ignored; fillers count, since keeping them is the point.
     */
    public function wordErrorRate(string $reference, string $hypothesis): float
    {
        $words = fn (string $text) => array_values(array_filter(explode(' ', (string) preg_replace(
            ['/[^\p{L}\p{N}\'\s]/u', '/\s+/u'],
            [' ', ' '],
            Str::lower($text),
        ))));

        $ref = $words($reference);
        $hyp = $words($hypothesis);

        if ($ref === []) {
            return $hyp === [] ? 0.0 : 1.0;
        }

        $previous = range(0, count($hyp));

        foreach ($ref as $i => $refWord) {
            $current = [$i + 1];

            foreach ($hyp as $j => $hypWord) {
                $current[] = min(
                    $previous[$j + 1] + 1,
                    $current[$j] + 1,
                    $previous[$j] + ($refWord === $hypWord ? 0 : 1),
                );
            }

            $previous = $current;
        }

        return $previous[count($hyp)] / count($ref);
    }
}
