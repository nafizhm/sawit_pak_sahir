<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'username' => 'required|string|max:255',
            'password' => 'required|string|max:255',
        ], [], ['password' => 'kata sandi']);

        $credentials['username'] = Str::lower($credentials['username']);
        $key = 'owner-login:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);
            throw ValidationException::withMessages(['username' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."]);
        }

        if (! Auth::attemptWhen($credentials, fn (User $user): bool => $user->canSignIn())) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages(['username' => 'Username atau kata sandi salah.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        if ($request->user()->hasMenuAccess('plantation_analytics')) {
            $request->session()->forget('url.intended');

            return to_route('plantation-analytics.index');
        }

        return redirect()->intended(route($request->user()->hasMenuAccess('dashboard') ? 'dashboard' : 'home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
