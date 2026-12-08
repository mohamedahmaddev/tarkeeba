<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Services\ApiMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

class PasswordResetLinkController extends Controller
{
    /**
     * Send the reset link through Mailjet's HTTPS API when it is configured,
     * because the free host blocks outbound SMTP. Returns false when the API is
     * not configured or the address has no account, so the normal mail path
     * still runs.
     */
    private function sendThroughApi(string $email): bool
    {
        if (! ApiMailer::configured()) {
            return false;
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return false;
        }

        $token = Password::broker()->createToken($user);
        $message = (new ResetPasswordNotification($token))->toMail($user);

        app(ApiMailer::class)->send($email, $user->name, $message);

        return true;
    }
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        // The answer is the same whether or not the address has an account, so
        // the form cannot be used to find out who is registered. A mail server
        // that is down or unreachable must not turn this page into an error.
        try {
            $sent = $this->sendThroughApi($request->string('email')->toString());

            if (! $sent) {
                Password::sendResetLink($request->only('email'));
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', __('site.auth.reset_link_sent'));
    }
}
