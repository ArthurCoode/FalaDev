<?php

namespace App\Interview\Contracts;

use App\Interview\Exceptions\InterviewerUnavailable;
use App\Interview\Hint;
use App\Interview\NextQuestion;
use App\Models\InterviewSession;
use App\Models\InterviewTurn;

/**
 * Decides what the interviewer asks next. Kept separate from the evaluator
 * (cursor/skills/FalaDev.md, section 14, item 7).
 */
interface Interviewer
{
    /**
     * The next question given the turns so far, or null when the interview
     * has covered what it planned to ask.
     *
     * @throws InterviewerUnavailable
     */
    public function nextQuestion(InterviewSession $session): ?NextQuestion;

    /**
     * A short hint for the current question that does not give the
     * solution away (FalaDev.md, section 6). In English, like the interview.
     *
     * @throws InterviewerUnavailable
     */
    public function hint(InterviewSession $session, InterviewTurn $turn): Hint;

    /**
     * Every line this interviewer can say that never changes, so it can be
     * pre-recorded. An LLM-based interviewer returns an empty list.
     *
     * @return list<string>
     */
    public function fixedLines(): array;
}
