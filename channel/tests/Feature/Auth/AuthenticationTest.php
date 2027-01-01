<?php

use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate using password and email OTP', function () {
    Mail::fake();

    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login.otp.show'));

    $this->assertGuest();

    $challengeId = session('otp.login.challenge_id');

    $this->get(route('login.otp.show'))
        ->assertOk()
        ->assertSee('Verifikasi kode OTP');

    $verify = $this->post(route('login.otp.verify'), [
        'otp_code' => captureOtpCode($user->email),
    ]);

    $verify
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect(OtpChallenge::query()->find($challengeId)?->isConsumed())->toBeTrue();
});

test('users can authenticate with phone number', function () {
    Mail::fake();

    $user = User::factory()->create(['phone' => '081234567890']);

    $response = $this->post(route('login.store'), [
        'email' => $user->phone,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login.otp.show'));

    $this->assertGuest();

    $this->post(route('login.otp.verify'), [
        'otp_code' => captureOtpCode($user->email),
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('users can resend the login OTP', function () {
    Mail::fake();
    config(['otp.resend_seconds' => 0]);

    $user = User::factory()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('login.otp.show'));

    $firstChallengeId = session('otp.login.challenge_id');

    $this->post(route('login.otp.resend'))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('login.otp.show'));

    $secondChallengeId = session('otp.login.challenge_id');

    expect($secondChallengeId)->not->toBe($firstChallengeId)
        ->and(OtpChallenge::query()->find($firstChallengeId)?->isConsumed())->toBeTrue();

    $this->post(route('login.otp.verify'), [
        'otp_code' => captureOtpCode($user->email),
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticatedAs($user);
});

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});
