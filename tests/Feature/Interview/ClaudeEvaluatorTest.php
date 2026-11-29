<?php

use App\Ai\Exceptions\ModelUnavailable;
use App\Enums\InterviewCategory;
use App\Enums\InterviewStatus;
use App\Evaluation\ClaudeEvaluator;
use App\Evaluation\Contracts\Evaluator;
use App\Jobs\EvaluateInterview;
use App\Models\InterviewSession;
use App\Models\InterviewTurn;
use App\Services\PilotMetrics;
use Tests\Support\FakeStructuredModel;

function claudeEvaluator(): FakeStructuredModel
{
    $model = new FakeStructuredModel;
    app()->instance(Evaluator::class, new ClaudeEvaluator($model, 'claude-opus-5-5'));

    return $model;
}

function sessionAwaitingReport(): InterviewSession
{
    $session = InterviewSession::factory()->create([
        'category' => InterviewCategory::Algorithms,
        'status' => InterviewStatus::Evaluating,
        'started_at' => now()->subMinutes(15),
        'completed_at' => now(),
    ]);

    InterviewTurn::factory()->for($session, 'session')->create([
        'position' => 1,
        'question' => 'How would you find two numbers that add up to a target?',
        'answer_transcript' => 'I would use a hash map. I store each number and look for the complement.',
        'answered_at' => now(),
        'metadata' => ['interviewer' => ['model' => 'claude-opus-5-5', 'input_tokens' => 1000, 'output_tokens' => 100, 'duration_ms' => 2000]],
    ]);
    InterviewTurn::factory()->for($session, 'session')->create([
        'position' => 2,
        'is_follow_up' => true,
        'question' => 'What is the complexity?',
        'answer_transcript' => 'It are O of n in time.',
        'answered_at' => now(),
    ]);

    return $session;
}

/**
 * @return array<string, mixed>
 */
function claudeReport(array $overrides = []): array
{
    return [
        'overall_score' => 4,
        'summary' => 'Boa abordagem, com explicação curta da complexidade.',
        'dimensions' => [
            ['key' => 'technical', 'score' => 4, 'explanation' => 'Abordagem correta.'],
            ['key' => 'reasoning', 'score' => 4, 'explanation' => 'Explicou a ideia.'],
            ['key' => 'communication', 'score' => 3, 'explanation' => 'Respostas curtas.'],
            ['key' => 'english', 'score' => 3, 'explanation' => 'Erro de concordância.'],
        ],
        'strengths' => [
            ['point' => 'Escolheu a estrutura certa.', 'evidence' => '"I would use a hash map."', 'position' => 1],
            ['point' => 'Inventado.', 'evidence' => 'I sorted the array first', 'position' => 1],
        ],
        'improvements' => [
            ['point' => 'Fale também do espaço.', 'evidence' => 'O of n in time', 'position' => 2, 'action' => 'Diga tempo e espaço.'],
            ['point' => 'Posição errada.', 'evidence' => 'O of n in time', 'position' => 9, 'action' => 'x'],
        ],
        'english_feedback' => [
            ['original' => 'It are O of n', 'suggestion' => 'It is O of n', 'explanation' => '"It" pede "is".', 'position' => 2],
        ],
        'next_steps' => ['Explique tempo e espaço em voz alta.', ' '],
        ...$overrides,
    ];
}

test('the report comes from Claude, with rubric labels and only real quotes', function () {
    $model = claudeEvaluator()->reply(claudeReport());
    $session = sessionAwaitingReport();

    EvaluateInterview::dispatchSync($session);

    $session->refresh();
    $evaluation = $session->evaluation;

    expect($session->status)->toBe(InterviewStatus::ReportReady)
        ->and($evaluation->evaluator)->toBe('claude-opus-5-5')
        ->and($evaluation->overall_score)->toBe(4)
        ->and(array_column($evaluation->dimensions, 'label'))->toBe(['Conteúdo técnico', 'Estrutura do raciocínio', 'Comunicação e clareza', 'Inglês'])
        ->and($evaluation->strengths)->toHaveCount(1)
        ->and($evaluation->strengths[0]['evidence'])->toBe('"I would use a hash map."')
        ->and($evaluation->improvements)->toHaveCount(1)
        ->and($evaluation->english_feedback)->toHaveCount(1)
        ->and($evaluation->next_steps)->toBe(['Explique tempo e espaço em voz alta.'])
        ->and($evaluation->metadata['dropped_quotes'])->toBe(2)
        ->and($evaluation->metadata['evaluator']['model'])->toBe('claude-opus-5-5')
        ->and($model->requests[0]['effort'])->toBe('high')
        ->and($model->requests[0]['prompt'])->toContain('It are O of n in time.');

    $this->actingAs($session->user)
        ->get(route('interviews.show', $session))
        ->assertInertia(fn ($page) => $page->where('evaluation.isSimulated', false));
});

test('a report missing a dimension is not saved and can be retried', function () {
    $report = claudeReport();
    array_pop($report['dimensions']);
    claudeEvaluator()->reply($report);
    $session = sessionAwaitingReport();

    EvaluateInterview::dispatchSync($session);

    expect($session->fresh()->status)->toBe(InterviewStatus::FailedRetryable)
        ->and($session->evaluation()->exists())->toBeFalse();
});

test('a score outside the scale is rejected', function () {
    claudeEvaluator()->reply(claudeReport(['overall_score' => 7]));
    $session = sessionAwaitingReport();

    EvaluateInterview::dispatchSync($session);

    expect($session->fresh()->status)->toBe(InterviewStatus::FailedRetryable);
});

test('when Claude is unavailable the transcript stays and the report can be retried', function () {
    claudeEvaluator()->reply(new ModelUnavailable('overloaded'));
    $session = sessionAwaitingReport();

    EvaluateInterview::dispatchSync($session);

    expect($session->fresh()->status)->toBe(InterviewStatus::FailedRetryable)
        ->and($session->turns()->whereNotNull('answer_transcript')->count())->toBe(2);
});

test('pilot metrics estimate the AI cost per interview', function () {
    claudeEvaluator()->reply(claudeReport());
    $session = sessionAwaitingReport();
    EvaluateInterview::dispatchSync($session);

    $ai = app(PilotMetrics::class)->summary(null)['ai'];

    // Interviewer: 1000 in / 100 out. Evaluator (fake reply): 1000 in / 200 out. Opus 5.5: $4 / $20 per million.
    expect($ai['interviews'])->toBe(1)
        ->and($ai['inputTokensAvg'])->toBe(2000)
        ->and($ai['outputTokensAvg'])->toBe(300)
        ->and($ai['costUsdAvg'])->toBe(0.014)
        ->and($ai['questionWaitMsAvg'])->toBe(2000);
});
