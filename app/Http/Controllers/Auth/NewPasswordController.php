<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class NewPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        $email = $request->string('email')->toString();
        $user = $email === '' ? null : \App\Models\User::query()->where('email', $email)->first();

        // A used or expired link should say so on the page instead of showing a
        // form that will refuse to save.
        $valid = $user !== null && Password::broker()->tokenExists($user, $token);

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
            'valid' => $valid,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, string $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => __('site.auth.reset_failed'),
            ]);
        }

        return redirect()->route('login')->with('status', __('site.auth.reset_done'));
    }
}
