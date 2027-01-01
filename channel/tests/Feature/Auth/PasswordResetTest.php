<?php

use App\Mail\OtpCodeMail;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

test('forgot password screen can be rendered', function () {
    $this->get(route('password.request'))->assertOk();
});

test('forgot password sends OTP only for registered email', function () {
    Mail::fake();

    $user = User::factory()->create();

    $response = $this->post(route('password.email'), ['email' => $user->email]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('password.reset.otp'));

    Mail::assertSent(OtpCodeMail::class, fn (OtpCodeMail $mail): bool => $mail->hasTo($user->email));

    expect(OtpChallenge::query()
        ->where('user_id', $user->id)
        ->where('purpose', 'password_reset')
        ->whereNull('consumed_at')
        ->exists())->toBeTrue();
});

test('forgot password returns a generic message for unknown email', function () {
    Mail::fake();

    $response = $this->post(route('password.email'), ['email' => 'unknown@example.com']);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('password.reset.otp'))
        ->assertSessionHas('status', 'Jika email terdaftar, kode OTP telah dikirim.');

    Mail::assertNothingSent();
});

test('reset password screen can be rendered after requesting OTP', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    $this->get(route('password.reset.otp'))
        ->assertOk()
        ->assertSee($user->email);
});

test('password can be reset with a valid OTP', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    $response = $this->post(route('password.update'), [
        'email' => $user->email,
        'otp_code' => captureOtpCode($user->email),
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login'));

    expect(Hash::check('new-password', (string) $user->fresh()->password))->toBeTrue()
        ->and(OtpChallenge::query()
            ->where('user_id', $user->id)
            ->where('purpose', 'password_reset')
            ->whereNotNull('consumed_at')
            ->exists())->toBeTrue();
});

test('password reset rejects an invalid OTP', function () {
    Mail::fake();

    $user = User::factory()->create();

    $this->post(route('password.email'), ['email' => $user->email]);

    $this->post(route('password.update'), [
        'email' => $user->email,
        'otp_code' => '000000',
        'password' => 'new-password',
        'password_confirmation' => 'new-password',
    ])->assertSessionHasErrors('otp_code');

    expect(Hash::check('password', (string) $user->fresh()->password))->toBeTrue();
});
