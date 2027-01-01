<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordResetOtpController extends Controller
{
    public function showRequest(): View
    {
        return view('pages::auth.forgot-password');
    }

    public function sendOtp(Request $request, OtpService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim((string) $validated['email']));
        $user = User::query()->where('email', $email)->first();

        if ($user !== null && $otp->cooldownRemaining($user, OtpService::PURPOSE_PASSWORD_RESET) === 0) {
            try {
                $otp->issue($user, OtpService::PURPOSE_PASSWORD_RESET);
            } catch (\Throwable $exception) {
                report($exception);
            }
        }

        $request->session()->put('password_reset_email', $email);

        return redirect()->route('password.reset.otp')
            ->with('status', 'Jika email terdaftar, kode OTP telah dikirim.');
    }

    public function showReset(Request $request): View|RedirectResponse
    {
        $email = (string) $request->session()->get('password_reset_email', '');

        if ($email === '') {
            return redirect()->route('password.request');
        }

        return view('pages::auth.reset-password', [
            'email' => $email,
        ]);
    }

    public function reset(Request $request, OtpService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'otp_code' => ['required', 'digits:6'],
            'password' => ['required', 'string', Password::default(), 'confirmed'],
            'password_confirmation' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'otp_code.required' => 'Kode OTP wajib diisi.',
            'otp_code.digits' => 'Kode OTP harus 6 digit.',
        ]);

        $email = Str::lower(trim((string) $validated['email']));
        $user = User::query()->where('email', $email)->first();
        $challenge = $user === null
            ? null
            : $otp->activeByEmail($user->email, OtpService::PURPOSE_PASSWORD_RESET);

        if (
            $user === null
            || $challenge === null
            || ! $otp->verify($challenge, (string) $validated['otp_code'], $user, OtpService::PURPOSE_PASSWORD_RESET)
        ) {
            return back()
                ->withErrors(['otp_code' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'])
                ->withInput($request->except('password', 'password_confirmation'));
        }

        $user->forceFill([
            'password' => $validated['password'],
        ])->save();

        $user->tokens()->delete();

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('status', 'Kata sandi berhasil diubah. Silakan masuk dengan kata sandi baru.');
    }
}
