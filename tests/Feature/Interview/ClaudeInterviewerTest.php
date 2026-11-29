<?php

use App\Ai\Exceptions\ModelUnavailable;
use App\Enums\InterviewCategory;
use App\Enums\InterviewDuration;
use App\Enums\InterviewLevel;
use App\Enums\InterviewStatus;
use App\Enums\PilotEventType;
use App\Interview\ClaudeInterviewer;
use App\Interview\Contracts\Interviewer;
use App\Models\InterviewSession;
use App\Models\PilotEvent;
use App\Models\UsageRecord;
use App\Models\User;
use Tests\Support\FakeStructuredModel;

function claudeInterviewer(): FakeStructuredModel
{
    $model = new FakeStructuredModel;
    app()->instance(Interviewer::class, new ClaudeInterviewer($model, 'claude-opus-5-5'));

    return $model;
}

function readyClaudeSession(array $attributes = []): InterviewSession
{
    return InterviewSession::factory()->ready()->create([
        'category' => InterviewCategory::SystemDesign,
        'level' => InterviewLevel::Senior,
        'duration_minutes' => InterviewDuration::Short,
        ...$attributes,
    ]);
}

function sendAnswer(InterviewSession $session, string $text)
{
    $turn = $session->turns()->whereNull('answered_at')->firstOrFail();

    return test()->actingAs($session->user)
        ->post(route('interviews.turns.answer', [$session, $turn]), ['transcript' => $text]);
}

function allowedActions(FakeStructuredModel $model, int $request): array
{
    return $model->requests[$request]['schema']['properties']['action']['enum'];
}

test('starting asks a main question written by Claude for the category and level', function () {
    $model = claudeInterviewer()->reply(['action' => 'new_question', 'question' => 'How would you design a rate limiter?']);
    $session = readyClaudeSession();

    $this->actingAs($session->user)->post(route('interviews.start', $session))->assertSessionHasNoErrors();

    $turn = $session->turns()->sole();
    expect($turn->question)->toBe('How would you design a rate limiter?')
        ->and($turn->is_follow_up)->toBeFalse()
        ->and($turn->metadata['interviewer'])->toMatchArray(['model' => 'claude-opus-5-5', 'input_tokens' => 1000, 'output_tokens' => 200])
        ->and(allowedActions($model, 0))->toBe(['new_question'])
        ->and($model->requests[0]['effort'])->toBe('low')
        ->and($model->requests[0]['system'])->toContain('system design')->toContain('senior developer');
});

test('after an answer Claude may dig deeper, and sees the answer to do it', function () {
    $model = claudeInterviewer()->reply(
        ['action' => 'new_question', 'question' => 'Design a URL shortener.'],
        ['action' => 'follow_up', 'question' => 'Why a hash instead of a counter?'],
    );
    $session = readyClaudeSession();
    $this->actingAs($session->user)->post(route('interviews.start', $session));

    sendAnswer($session, 'I would hash the long URL with MD5.')->assertSessionHasNoErrors();

    $turns = $session->turns()->orderBy('position')->get();
    expect($turns)->toHaveCount(2)
        ->and($turns[1]->is_follow_up)->toBeTrue()
        ->and($turns[1]->question)->toBe('Why a hash instead of a counter?')
        ->and(allowedActions($model, 1))->toBe(['follow_up', 'new_question'])
        ->and($model->requests[1]['prompt'])->toContain("<answer>\nI would hash the long URL with MD5.\n</answer>");
});

test('follow-ups are limited, then Claude must move to a new question', function () {
    $model = claudeInterviewer()->reply(
        ['action' => 'new_question', 'question' => 'Q1'],
        ['action' => 'follow_up', 'question' => 'F1'],
        ['action' => 'follow_up', 'question' => 'F2'],
        ['action' => 'new_question', 'question' => 'Q2'],
    );
    $session = readyClaudeSession();
    $this->actingAs($session->user)->post(route('interviews.start', $session));

    sendAnswer($session, 'a');
    sendAnswer($session, 'b');
    sendAnswer($session, 'c');

    expect(allowedActions($model, 3))->toBe(['new_question'])
        ->and($session->turns()->get()->last()->question)->toBe('Q2');
});

test('after the last main question Claude may end, and the report starts', function () {
    $model = claudeInterviewer()->reply(
        ['action' => 'new_question', 'question' => 'Q1'],
        ['action' => 'new_question', 'question' => 'Q2'],
        ['action' => 'new_question', 'question' => 'Q3'],
        ['action' => 'end', 'question' => ''],
    );
    $session = readyClaudeSession();
    $this->actingAs($session->user)->post(route('interviews.start', $session));

    sendAnswer($session, 'a');
    sendAnswer($session, 'b');
    sendAnswer($session, 'c');

    expect(allowedActions($model, 3))->toBe(['follow_up', 'end'])
        ->and($session->fresh()->completed_at)->not->toBeNull()
        ->and($session->turns()->count())->toBe(3);
});

test('when nothing is left to ask the interview ends without calling Claude', function () {
    $model = claudeInterviewer()->reply(
        ['action' => 'new_question', 'question' => 'Q1'],
        ['action' => 'new_question', 'question' => 'Q2'],
        ['action' => 'new_question', 'question' => 'Q3'],
        ['action' => 'follow_up', 'question' => 'F1'],
        ['action' => 'follow_up', 'question' => 'F2'],
    );
    $session = readyClaudeSession();
    $this->actingAs($session->user)->post(route('interviews.start', $session));

    foreach (range(1, 5) as $i) {
        sendAnswer($session, "answer {$i}");
    }

    expect($model->requests)->toHaveCount(5)
        ->and($session->fresh()->completed_at)->not->toBeNull();
});

test('if Claude fails on an answer, nothing is saved and sending again works', function () {
    claudeInterviewer()->reply(
        ['action' => 'new_question', 'question' => 'Q1'],
        new ModelUnavailable('overloaded'),
        ['action' => 'follow_up', 'question' => 'F1'],
    );
    $session = readyClaudeSession();
    $this->actingAs($session->user)->post(route('interviews.start', $session));

    sendAnswer($session, 'My answer.')->assertSessionHasErrors('status');

    $first = $session->turns()->sole();
    expect($first->answered_at)->toBeNull()
        ->and(PilotEvent::where('type', PilotEventType::InterviewerFailed)->count())->toBe(1);

    sendAnswer($session, 'My answer.')->assertSessionHasNoErrors();

    expect($first->fresh()->answer_transcript)->toBe('My answer.')
        ->and($session->turns()->count())->toBe(2);
});

test('if Claude fails on the first question, the interview is not started nor counted', function () {
    claudeInterviewer()->reply(new ModelUnavailable('network'));
    $session = readyClaudeSession();

    $this->actingAs($session->user)
        ->post(route('interviews.start', $session))
        ->assertSessionHasErrors('status');

    $session->refresh();
    expect($session->status)->toBe(InterviewStatus::Ready)
        ->and($session->started_at)->toBeNull()
        ->and($session->turns()->count())->toBe(0)
        ->and(UsageRecord::count())->toBe(0);
});

test('an action outside the allowed ones counts as a failure', function () {
    claudeInterviewer()->reply(['action' => 'follow_up', 'question' => 'Follow-up with nothing to follow?']);
    $session = readyClaudeSession();

    $this->actingAs($session->user)
        ->post(route('interviews.start', $session))
        ->assertSessionHasErrors('status');

    expect($session->turns()->count())->toBe(0);
});

test('the Claude interviewer has no fixed lines to pre-record', function () {
    expect((new ClaudeInterviewer(new FakeStructuredModel, 'claude-opus-5-5'))->fixedLines())->toBe([]);
});

test('asking for a hint records it, and asking again returns the same one', function () {
    $model = claudeInterviewer()->reply(
        ['action' => 'new_question', 'question' => 'Design a URL shortener.'],
        ['hint' => 'Think about how many links are created per day.'],
    );
    $session = readyClaudeSession();
    $this->actingAs($session->user)->post(route('interviews.start', $session));
    $turn = $session->turns()->sole();

    foreach (range(1, 2) as $_) {
        $this->actingAs($session->user)
            ->postJson(route('interviews.turns.hint', [$session, $turn]))
            ->assertOk()
            ->assertJson(['hint' => 'Think about how many links are created per day.']);
    }

    $turn->refresh();
    expect($model->requests)->toHaveCount(2)
        ->and($turn->hint_used)->toBeTrue()
        ->and($turn->metadata['hint']['model'])->toBe('claude-opus-5-5')
        ->and($model->requests[1]['prompt'])->toContain('Current question, not answered yet: Design a URL shortener.');
});

test('the hint is shown to the interviewer and the evaluator afterwards', function () {
    $model = claudeInterviewer()->reply(
        ['action' => 'new_question', 'question' => 'Q1'],
        ['hint' => 'Start small.'],
        ['action' => 'follow_up', 'question' => 'F1'],
    );
    $session = readyClaudeSession();
    $this->actingAs($session->user)->post(route('interviews.start', $session));
    $turn = $session->turns()->sole();
    $this->actingAs($session->user)->postJson(route('interviews.turns.hint', [$session, $turn]));

    sendAnswer($session, 'My answer.');

    expect($model->requests[2]['prompt'])->toContain('You gave this hint before the answer: Start small.');
});

test('a hint for an answered question or another user is refused', function () {
    claudeInterviewer()->reply(
        ['action' => 'new_question', 'question' => 'Q1'],
        ['action' => 'follow_up', 'question' => 'F1'],
    );
    $session = readyClaudeSession();
    $this->actingAs($session->user)->post(route('interviews.start', $session));
    $first = $session->turns()->sole();
    sendAnswer($session, 'done');

    $this->actingAs($session->user)
        ->postJson(route('interviews.turns.hint', [$session, $first]))
        ->assertStatus(422);

    $this->actingAs(User::factory()->create())
        ->postJson(route('interviews.turns.hint', [$session, $first]))
        ->assertNotFound();
});

test('when Claude fails to give a hint, the user can try again', function () {
    claudeInterviewer()->reply(
        ['action' => 'new_question', 'question' => 'Q1'],
        new ModelUnavailable('overloaded'),
    );
    $session = readyClaudeSession();
    $this->actingAs($session->user)->post(route('interviews.start', $session));
    $turn = $session->turns()->sole();

    $this->actingAs($session->user)
        ->postJson(route('interviews.turns.hint', [$session, $turn]))
        ->assertStatus(422)
        ->assertJsonPath('message', 'Não foi possível gerar uma dica agora. Tente de novo em instantes.');

    expect($turn->fresh()->hint_used)->toBeFalse();
});
