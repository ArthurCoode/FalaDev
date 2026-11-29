<?php

use App\Enums\InterviewStatus;
use App\Models\InterviewSession;

test('the daily site limit stops new interviews once reached, for everyone but admins', function () {
    config(['faladev.usage.daily_site_limit' => 1]);
    $first = InterviewSession::factory()->ready()->create();
    $second = InterviewSession::factory()->ready()->create();

    $this->actingAs($first->user)->post(route('interviews.start', $first))->assertSessionHasNoErrors();
    $this->actingAs($second->user)->post(route('interviews.start', $second))->assertSessionHasErrors('usage');

    expect($second->fresh()->status)->toBe(InterviewStatus::Ready);

    config(['faladev.pilot.admins' => [strtolower($second->user->email)]]);
    $this->actingAs($second->user)->post(route('interviews.start', $second))->assertSessionHasNoErrors();

    expect($second->fresh()->status)->toBe(InterviewStatus::Asking);
});

test('without a daily site limit nothing changes', function () {
    config(['faladev.usage.daily_site_limit' => 0]);

    foreach (range(1, 3) as $_) {
        $session = InterviewSession::factory()->ready()->create();
        $this->actingAs($session->user)->post(route('interviews.start', $session))->assertSessionHasNoErrors();
    }
});
