<?php

use App\Mail\OtpCodeMail;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('api login sends an OTP challenge without issuing a token', function () {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'nasabah@example.com',
        'password' => Hash::make('password'),
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'message',
            'data' => ['challenge_id', 'masked_email', 'expires_at', 'resend_after_seconds'],
        ])
        ->assertJsonMissingPath('data.token');

    Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail): bool => $mail->hasTo($user->email));

    expect(OtpChallenge::query()
        ->where('user_id', $user->id)
        ->where('purpose', 'login')
        ->whereNull('consumed_at')
        ->exists())->toBeTrue();
});

test('api login accepts phone number', function () {
    Mail::fake();

    $user = User::factory()->create([
        'phone' => '081234567890',
        'password' => Hash::make('password'),
    ]);

    $response = $this->postJson('/api/v1/auth/login', [
        'email' => $user->phone,
        'password' => 'password',
    ]);

    $response->assertOk()
        ->assertJsonStructure(['data' => ['challenge_id', 'masked_email']]);

    Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail): bool => $mail->hasTo($user->email));
});

test('api login verifies OTP and returns token', function () {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'nasabah@example.com',
        'password' => Hash::make('password'),
    ]);

    $challengeId = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk()->json('data.challenge_id');

    $response = $this->postJson('/api/v1/auth/login/otp/verify', [
        'challenge_id' => $challengeId,
        'otp_code' => captureOtpCode($user->email),
    ]);

    $response->assertOk()
        ->assertJsonStructure(['message', 'data' => ['user', 'token']])
        ->assertJsonPath('data.user.id', $user->id);
});

test('api login rejects an invalid OTP', function () {
    Mail::fake();

    $user = User::factory()->create([
        'email' => 'nasabah@example.com',
        'password' => Hash::make('password'),
    ]);

    $challengeId = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk()->json('data.challenge_id');

    $this->postJson('/api/v1/auth/login/otp/verify', [
        'challenge_id' => $challengeId,
        'otp_code' => '000000',
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['otp_code']);
});

test('api profile update accepts employment completeness fields', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->putJson('/api/v1/me/profile', [
        'phone' => '081234567890',
        'address' => 'Jl. Contoh No. 1, Medan',
        'occupation' => 'Karyawan Swasta',
        'work_duration' => 4,
        'monthly_income' => 7500000,
        'monthly_expense' => 2750000,
    ], ['Idempotency-Key' => (string) Str::uuid()])->assertOk()
        ->assertJsonPath('data.work_duration', 4)
        ->assertJsonPath('data.monthly_expense', 2750000);
});

test('api document requirements are exposed', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/me/documents/requirements')
        ->assertOk()
        ->assertJsonPath('data', ['ktp', 'kk', 'slip_gaji']);
});

test('api me requires authentication', function () {
    $this->getJson('/api/v1/auth/me')->assertUnauthorized();
});

test('api me returns authenticated user', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id);
});

test('api me returns masked nik only', function () {
    $user = User::factory()->create(['nik' => '3204012345678904']);
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.nik_masked', '3204••••••••8904')
        ->assertJsonMissingPath('data.nik');
});

test('api register creates nasabah and token', function () {
    $response = $this->postJson('/api/v1/auth/register', [
        'name' => 'Nasabah Baru',
        'nik' => '3204012345678902',
        'phone' => '081234567891',
        'email' => 'baru@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
        'terms' => '1',
    ]);

    $response->assertCreated()
        ->assertJsonStructure(['data' => ['user', 'token']]);

    $user = User::query()->where('email', 'baru@example.com')->firstOrFail();

    expect($user->hasRole('Nasabah'))->toBeTrue()
        ->and($user->nik)->toBe('3204012345678902')
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and($user->privacy_policy_version)->toBe('1.0');
});
