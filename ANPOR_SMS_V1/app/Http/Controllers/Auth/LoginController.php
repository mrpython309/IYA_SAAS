<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Support\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    public function create()
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request)
    {
        $input = trim((string) $request->input('email'));
        $password = (string) $request->input('password');

        $user = \App\Models\User::query()
            ->where('email', $input)
            ->orWhereRaw('LOWER(email) = ?', [strtolower($input)])
            ->when(strtolower($input) === 'admin', function ($query) {
                $query->orWhere('email', 'admin@annapoorna.local')
                      ->orWhere('email', 'admin@admin.com');
            })
            ->first();

        $attemptSuccess = false;
        if ($user) {
            if (\Illuminate\Support\Facades\Hash::check($password, $user->password)) {
                Auth::login($user, $request->boolean('remember'));
                $attemptSuccess = true;
            }
        }

        if (! $attemptSuccess) {
            if (! Auth::attempt(['email' => $input, 'password' => $password], $request->boolean('remember'))) {
                throw ValidationException::withMessages([
                    'email' => 'These credentials do not match our records.',
                ]);
            }
        }

        if (! Auth::user()->isActive()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'This account is inactive. Ask an administrator to activate it.',
            ]);
        }

        $request->session()->regenerate();
        Auth::user()->forceFill(['last_login_at' => now()])->save();
        ActivityLogger::log('login', Auth::user()->name.' logged in.');

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request)
    {
        ActivityLogger::log('logout', $request->user()->name.' logged out.');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
