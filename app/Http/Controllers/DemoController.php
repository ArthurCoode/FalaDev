<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * "Entrar sem cadastro": creates a throwaway account and signs it in, so
 * anyone who clones the repository can try every feature right away.
 *
 * The account is a normal user with is_demo set: same rules, same limits.
 * Its e-mail is never real, it starts verified, and it is deleted with all
 * its data after faladev.demo.lifetime_days (User::prunable).
 */
class DemoController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('faladev.demo.enabled'), 404);

        $user = new User([
            'name' => 'Visitante',
            'email' => 'visitante-'.Str::lower((string) Str::ulid()).'@demo.faladev.local',
            // Nobody knows this password: the account is only reachable from this session.
            'password' => Str::password(40),
        ]);
        $user->is_demo = true;
        $user->email_verified_at = now();
        $user->save();

        Auth::login($user);
        $request->session()->regenerate();

        return to_route('dashboard');
    }
}
