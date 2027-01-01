<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginOtpController extends Controller
{
    public function store(Request $request, OtpService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email atau nomor HP wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $identifier = Str::lower(trim((string) $validated['email']));
        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if ($user === null || ! Hash::check((string) $validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email/HP atau kata sandi tidak sesuai.',
            ]);
        }

        try {
            $challenge = $otp->issue($user, OtpService::PURPOSE_LOGIN);
        } catch (\Throwable $exception) {
            report($exception);

            throw ValidationException::withMessages([
                'email' => 'Gagal mengirim kode OTP. Silakan coba lagi.',
            ]);
        }

        $request->session()->put('otp.login.challenge_id', $challenge->id);
        $request->session()->put('otp.login.remember', $request->boolean('remember'));

        return redirect()->route('login.otp.show');
    }

    public function show(Request $request, OtpService $otp): View|RedirectResponse
    {
        $challenge = $this->pendingChallenge($request);

        if ($challenge === null) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi verifikasi sudah berakhir. Silakan masuk kembali.']);
        }

        return view('pages::auth.login-otp', [
            'maskedEmail' => $otp->maskEmail($challenge->email),
            'expiresAt' => $challenge->expires_at,
            'resendIn' => $otp->describe($challenge)['resend_after_seconds'],
        ]);
    }

    public function verify(Request $request, OtpService $otp): RedirectResponse
    {
        $validated = $request->validate([
            'otp_code' => ['required', 'digits:6'],
        ], [
            'otp_code.required' => 'Kode OTP wajib diisi.',
            'otp_code.digits' => 'Kode OTP harus 6 digit.',
        ]);

        $challenge = $this->pendingChallenge($request);
        $user = $challenge?->user;

        if (
            $challenge === null
            || $user === null
            || ! $otp->verify($challenge, (string) $validated['otp_code'], $user, OtpService::PURPOSE_LOGIN)
        ) {
            return back()
                ->withErrors(['otp_code' => 'Kode OTP tidak valid atau sudah kedaluwarsa.'])
                ->withInput();
        }

        $remember = (bool) $request->session()->pull('otp.login.remember', false);
        $request->session()->forget('otp.login.challenge_id');

        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }

    public function resend(Request $request, OtpService $otp): RedirectResponse
    {
        $challenge = $this->pendingChallenge($request);
        $user = $challenge?->user;

        if ($challenge === null || $user === null) {
            return redirect()->route('login')
                ->withErrors(['email' => 'Sesi verifikasi sudah berakhir. Silakan masuk kembali.']);
        }

        $wait = $otp->cooldownRemaining($user, OtpService::PURPOSE_LOGIN);

        if ($wait > 0) {
            return back()->withErrors(['otp_code' => 'Tunggu '.$wait.' detik sebelum mengirim ulang kode.']);
        }

        try {
            $newChallenge = $otp->issue($user, OtpService::PURPOSE_LOGIN);
        } catch (\Throwable $exception) {
            report($exception);

            return back()->withErrors(['otp_code' => 'Gagal mengirim kode OTP. Silakan coba lagi.']);
        }

        $request->session()->put('otp.login.challenge_id', $newChallenge->id);

        return redirect()->route('login.otp.show')->with('status', 'Kode OTP baru telah dikirim ke email Anda.');
    }

    private function pendingChallenge(Request $request): ?OtpChallenge
    {
        $challengeId = $request->session()->get('otp.login.challenge_id');

        if (! is_string($challengeId) || $challengeId === '') {
            return null;
        }

        $challenge = OtpChallenge::query()->find($challengeId);

        if ($challenge === null || $challenge->purpose !== OtpService::PURPOSE_LOGIN || $challenge->isConsumed()) {
            $request->session()->forget('otp.login.challenge_id');

            return null;
        }

        return $challenge;
    }
}
