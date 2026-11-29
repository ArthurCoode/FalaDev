<?php

use App\Models\InterviewSession;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Inertia\Testing\AssertableInertia as Assert;

test('a guest can enter without signing up and lands on the dashboard', function () {
    $this->post(route('demo'))->assertRedirect(route('dashboard'));

    $user = User::sole();
    $this->assertAuthenticatedAs($user);
    expect($user->is_demo)->toBeTrue()
        ->and($user->hasVerifiedEmail())->toBeTrue()
        ->and($user->email)->toEndWith('@demo.faladev.local');

    $this->get(route('dashboard'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.user.is_demo', true)
            ->where('demo.lifetimeDays', 7));
});

test('each demo entry gets its own account', function () {
    $this->post(route('demo'));
    auth()->logout();
    $this->post(route('demo'));

    expect(User::where('is_demo', true)->count())->toBe(2);
});

test('signed-in users are not sent to a demo account', function () {
    $this->actingAs(User::factory()->create())->post(route('demo'))->assertRedirect();

    expect(User::where('is_demo', true)->count())->toBe(0);
});

test('demo access can be turned off', function () {
    config(['faladev.demo.enabled' => false]);

    $this->post(route('demo'))->assertNotFound();
    $this->get(route('home'))->assertDontSee('Entrar sem cadastro');
});

test('the landing page offers demo access to guests', function () {
    $this->get(route('home'))->assertSee('Entrar sem cadastro');
});

test('expired demo accounts are pruned with their data; real accounts stay', function () {
    $old = User::factory()->create(['is_demo' => true, 'created_at' => now()->subDays(8)]);
    InterviewSession::factory()->for($old)->create();
    $recent = User::factory()->create(['is_demo' => true, 'created_at' => now()->subDays(2)]);
    $real = User::factory()->create(['created_at' => now()->subYear()]);

    Artisan::call('model:prune', ['--model' => [User::class]]);

    expect(User::find($old->id))->toBeNull()
        ->and(InterviewSession::count())->toBe(0)
        ->and(User::find($recent->id))->not->toBeNull()
        ->and(User::find($real->id))->not->toBeNull();
});
