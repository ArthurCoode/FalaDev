<?php

use App\Http\Controllers\ChallengeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DemoController;
use App\Http\Controllers\InterviewSessionController;
use App\Http\Controllers\InterviewTurnController;
use App\Http\Controllers\PilotEventController;
use App\Http\Controllers\PilotMetricsController;
use App\Http\Controllers\StudyController;
use App\Http\Controllers\TutorialController;
use Illuminate\Support\Facades\Route;

// Public pages are plain Blade (server-rendered HTML for search engines).
Route::view('/', 'landing')->name('home');
Route::view('privacidade', 'privacy')->name('privacy');

// "Entrar sem cadastro": a throwaway account, deleted after a few days.
Route::post('demo', [DemoController::class, 'store'])
    ->middleware(['guest', 'throttle:5,1'])
    ->name('demo');
Route::get('sitemap.xml', fn () => response()
    ->view('sitemap', ['urls' => [route('home'), route('privacy')]])
    ->header('Content-Type', 'application/xml'))->name('sitemap');
Route::get('robots.txt', fn () => response(implode('
', [
    'User-agent: *',
    'Disallow: /dashboard',
    'Disallow: /interviews',
    'Disallow: /settings',
    'Disallow: /pilot',
    'Disallow: /study',
    'Disallow: /challenges',
    'Disallow: /tutorial',
    '',
    'Sitemap: '.route('sitemap'),
]))->header('Content-Type', 'text/plain'))->name('robots');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');
    Route::inertia('tutorial', 'Tutorial')->name('tutorial');
    Route::post('tutorial/dismiss', [TutorialController::class, 'dismiss'])->name('tutorial.dismiss');
    Route::post('tutorial/restore', [TutorialController::class, 'restore'])->name('tutorial.restore');

    Route::get('interviews', [InterviewSessionController::class, 'index'])->name('interviews.index');
    Route::get('interviews/create', [InterviewSessionController::class, 'create'])->name('interviews.create');
    Route::post('interviews', [InterviewSessionController::class, 'store'])->name('interviews.store');
    Route::get('interviews/{interviewSession}', [InterviewSessionController::class, 'show'])
        ->whereNumber('interviewSession')
        ->name('interviews.show');
    Route::delete('interviews/{interviewSession}', [InterviewSessionController::class, 'destroy'])
        ->whereNumber('interviewSession')
        ->name('interviews.destroy');
    Route::post('interviews/{interviewSession}/ready', [InterviewSessionController::class, 'markReady'])
        ->whereNumber('interviewSession')
        ->name('interviews.ready');
    Route::post('interviews/{interviewSession}/start', [InterviewSessionController::class, 'start'])
        ->whereNumber('interviewSession')
        ->name('interviews.start');
    Route::post('interviews/{interviewSession}/evaluation', [InterviewSessionController::class, 'retryEvaluation'])
        ->whereNumber('interviewSession')
        ->middleware('throttle:10,1')
        ->name('interviews.evaluation.retry');
    Route::post('interviews/{interviewSession}/evaluation/feedback', [InterviewSessionController::class, 'rateEvaluation'])
        ->whereNumber('interviewSession')
        ->middleware('throttle:10,1')
        ->name('interviews.evaluation.feedback');
    Route::post('interviews/{interviewSession}/finish', [InterviewSessionController::class, 'finish'])
        ->whereNumber('interviewSession')
        ->name('interviews.finish');

    // Study track: lessons, the review of missed phrases and the streak.
    Route::get('study', [StudyController::class, 'index'])->name('study.index');
    Route::get('study/review', [StudyController::class, 'review'])->name('study.review');
    Route::post('study/review', [StudyController::class, 'completeReview'])
        ->middleware('throttle:30,1')
        ->name('study.review.complete');
    Route::get('study/lessons/{lesson}', [StudyController::class, 'lesson'])
        ->where('lesson', '[a-z0-9-]+')
        ->name('study.lessons.show');
    Route::post('study/lessons/{lesson}', [StudyController::class, 'completeLesson'])
        ->where('lesson', '[a-z0-9-]+')
        ->middleware('throttle:30,1')
        ->name('study.lessons.complete');

    // Code challenges: problems in English, six per language. Each run
    // starts a container on the server, so it is rate limited.
    Route::get('challenges', [ChallengeController::class, 'index'])->name('challenges.index');
    Route::get('challenges/{challenge}', [ChallengeController::class, 'show'])
        ->where('challenge', '[a-z0-9-]+')
        ->name('challenges.show');
    Route::post('challenges/{challenge}/run', [ChallengeController::class, 'run'])
        ->where('challenge', '[a-z0-9-]+')
        ->middleware('throttle:20,1')
        ->name('challenges.run');

    // Pilot (FalaDev.md, section 12): technical events and the metrics page.
    Route::post('pilot/events', PilotEventController::class)
        ->middleware('throttle:30,1')
        ->name('pilot.events.store');
    Route::get('pilot/metrics', PilotMetricsController::class)->name('pilot.metrics');

    Route::prefix('interviews/{interviewSession}/turns/{turn}')
        ->whereNumber(['interviewSession', 'turn'])
        ->name('interviews.turns.')
        ->group(function () {
            // Each call goes to the STT provider, so it is rate limited.
            Route::post('transcribe', [InterviewTurnController::class, 'transcribe'])
                ->middleware('throttle:20,1')
                ->name('transcribe');
            Route::post('answer', [InterviewTurnController::class, 'answer'])->name('answer');
            Route::post('repeat', [InterviewTurnController::class, 'repeat'])->name('repeat');
            // May call the LLM; the same hint is returned on repeated clicks.
            Route::post('hint', [InterviewTurnController::class, 'hint'])
                ->middleware('throttle:10,1')
                ->name('hint');
        });
});

require __DIR__.'/settings.php';
