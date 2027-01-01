<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class PasswordResetController extends Controller
{
    public function forgot(Request $request, OtpService $otp): JsonResponse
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

        return $this->success(null, 'Jika email terdaftar, kode OTP telah dikirim.');
    }

    public function reset(Request $request, OtpService $otp): JsonResponse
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
            || ! $otp->verify($challenge, $validated['otp_code'], $user, OtpService::PURPOSE_PASSWORD_RESET)
        ) {
            return $this->error('Kode OTP tidak valid atau sudah kedaluwarsa.', 422, [
                'otp_code' => ['Kode OTP tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $user->forceFill([
            'password' => $validated['password'],
        ])->save();

        $user->tokens()->delete();

        return $this->success(null, 'Kata sandi berhasil diubah.');
    }
}
