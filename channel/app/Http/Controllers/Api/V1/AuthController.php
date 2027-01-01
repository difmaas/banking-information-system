<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\EnsureCoreCustomer;
use App\Actions\Fortify\CreateNewUser;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\OtpChallenge;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function login(LoginRequest $request, OtpService $otp): JsonResponse
    {
        $identifier = Str::lower(trim($request->string('email')->toString()));

        $user = User::query()
            ->where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();

        if ($user === null || ! Hash::check($request->string('password')->toString(), $user->password)) {
            return $this->error('Invalid credentials.', 401);
        }

        try {
            $challenge = $otp->issue($user, OtpService::PURPOSE_LOGIN);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->error('Gagal mengirim kode OTP. Silakan coba lagi.', 503);
        }

        return $this->success($otp->describe($challenge), 'Kode OTP telah dikirim ke email Anda.');
    }

    public function verifyLoginOtp(Request $request, OtpService $otp): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'uuid'],
            'otp_code' => ['required', 'digits:6'],
        ], [
            'challenge_id.required' => 'Sesi verifikasi tidak valid.',
            'challenge_id.uuid' => 'Sesi verifikasi tidak valid.',
            'otp_code.required' => 'Kode OTP wajib diisi.',
            'otp_code.digits' => 'Kode OTP harus 6 digit.',
        ]);

        $challenge = OtpChallenge::query()->find($validated['challenge_id']);
        $user = $challenge?->user;

        if (
            $challenge === null
            || $user === null
            || ! $otp->verify($challenge, $validated['otp_code'], $user, OtpService::PURPOSE_LOGIN)
        ) {
            return $this->error('Kode OTP tidak valid atau sudah kedaluwarsa.', 422, [
                'otp_code' => ['Kode OTP tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        app(EnsureCoreCustomer::class)->handle($user);

        $token = $user->createToken('api')->plainTextToken;

        return $this->success([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Login berhasil.');
    }

    public function resendLoginOtp(Request $request, OtpService $otp): JsonResponse
    {
        $validated = $request->validate([
            'challenge_id' => ['required', 'uuid'],
        ], [
            'challenge_id.required' => 'Sesi verifikasi tidak valid.',
            'challenge_id.uuid' => 'Sesi verifikasi tidak valid.',
        ]);

        $challenge = OtpChallenge::query()->find($validated['challenge_id']);
        $user = $challenge?->user;

        if (
            $challenge === null
            || $user === null
            || $challenge->purpose !== OtpService::PURPOSE_LOGIN
            || $challenge->isConsumed()
        ) {
            return $this->error('Sesi verifikasi sudah tidak berlaku. Silakan masuk kembali.', 422);
        }

        $wait = $otp->cooldownRemaining($user, OtpService::PURPOSE_LOGIN);

        if ($wait > 0) {
            return $this->error('Tunggu '.$wait.' detik sebelum mengirim ulang kode.', 429);
        }

        try {
            $newChallenge = $otp->issue($user, OtpService::PURPOSE_LOGIN);
        } catch (\Throwable $exception) {
            report($exception);

            return $this->error('Gagal mengirim kode OTP. Silakan coba lagi.', 503);
        }

        return $this->success($otp->describe($newChallenge), 'Kode OTP baru telah dikirim ke email Anda.');
    }

    public function register(RegisterRequest $request, CreateNewUser $creator): JsonResponse
    {
        $user = $creator->create($request->validated());
        $token = $user->createToken('api')->plainTextToken;

        return $this->success([
            'user' => new UserResource($user),
            'token' => $token,
        ], 'Registrasi berhasil.', 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return $this->success(null, 'Logout berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        $request->user()->load('roles');

        return $this->success(new UserResource($request->user()));
    }
}
