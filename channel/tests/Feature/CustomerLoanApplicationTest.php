<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Mockery;

test('nasabah can simulate and submit a loan application with OTP', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test('pages::customer.loan-application')
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->call('simulate')
        ->assertHasNoErrors()
        ->assertSet('simulation.monthly_installment', 895833.33);

    $component->call('submit')
        ->assertHasNoErrors()
        ->assertSet('needsOtp', true)
        ->assertSet('otpChallengeId', fn (string $id): bool => $id !== '')
        ->assertNoRedirect();

    $challengeId = $component->get('otpChallengeId');

    $component->set('otpCode', captureOtpCode($user->email))
        ->call('confirmAndSubmit')
        ->assertHasNoErrors()
        ->assertRedirect(route('customer.loans'));

    expect(OtpChallenge::query()->find($challengeId)?->isConsumed())->toBeTrue();
});

test('loan submission is blocked when required documents are missing', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test('pages::customer.loan-application')
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->set('documents', [
            ['type' => 'ktp', 'name' => 'ktp.jpg', 'size' => 100],
        ]);

    expect($component->instance()->missingDocuments())->toBe(['kk', 'slip_gaji']);

    $component->call('submit')
        ->assertHasNoErrors()
        ->assertSet('needsOtp', false)
        ->assertNoRedirect();

    Mail::assertNothingSent();
});

test('loan submission requires OTP confirmation and rejects an invalid code', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test('pages::customer.loan-application')
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('needsOtp', true)
        ->assertNoRedirect();

    $challenge = OtpChallenge::query()->firstOrFail();
    expect($challenge->purpose)->toBe('transaction')
        ->and($challenge->payload_hash)->not->toBeNull();

    $component->set('otpCode', '000000')
        ->call('confirmAndSubmit')
        ->assertHasErrors(['otpCode'])
        ->assertSet('needsOtp', true)
        ->assertNoRedirect();

    expect($challenge->fresh()->attempts)->toBe(1)
        ->and($challenge->fresh()->consumed_at)->toBeNull();

    $component->set('otpCode', captureOtpCode($user->email))
        ->call('confirmAndSubmit')
        ->assertHasNoErrors()
        ->assertRedirect(route('customer.loans'));
});

test('changing application data after requesting OTP requires a new OTP', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test('pages::customer.loan-application')
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->call('submit')
        ->assertSet('needsOtp', true);
    $challengeId = $component->get('otpChallengeId');

    $component->set('amount', '6000000')
        ->assertSet('needsOtp', false)
        ->assertSet('otpChallengeId', '')
        ->assertSet('otpCode', '')
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('needsOtp', true)
        ->assertSet('otpChallengeId', fn (string $id): bool => $id !== '' && $id !== $challengeId);

    expect(OtpChallenge::query()->find($challengeId)?->consumed_at)->not->toBeNull();
    Mail::assertSentCount(2);
});

test('loan application wizard advances through the three steps', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::customer.loan-application')
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->call('nextStep')
        ->assertHasNoErrors()
        ->assertSet('step', 2)
        ->assertSee('Tujuan & Dokumen')
        ->set('purpose', 'Modal usaha')
        ->call('nextStep')
        ->assertHasNoErrors()
        ->assertSet('step', 3)
        ->assertSee('Tinjau Pengajuan');
});

test('loan application wizard stays on step two when documents are incomplete', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::customer.loan-application')
        ->set('step', 2)
        ->set('purpose', 'Modal usaha')
        ->set('documents', [
            ['type' => 'ktp', 'name' => 'ktp.jpg'],
        ])
        ->call('nextStep')
        ->assertSet('step', 2)
        ->assertSee('Kurang: Kartu Keluarga, Slip Gaji');
});

test('loan application review requires consent before requesting OTP', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    Livewire::test('pages::customer.loan-application')
        ->set('step', 3)
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->call('submit')
        ->assertHasErrors('consent')
        ->assertSet('needsOtp', false)
        ->set('consent', true)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('needsOtp', true);

    Mail::assertSentCount(1);
});

test('loan application review submits after consent and OTP verification', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $component = Livewire::test('pages::customer.loan-application')
        ->set('step', 3)
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->set('consent', true)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('needsOtp', true);

    $component->set('otpCode', captureOtpCode($user->email))
        ->call('confirmAndSubmit')
        ->assertHasNoErrors()
        ->assertRedirect(route('customer.loans'));
});

test('loan application recalculates the simulation when amount or tenor changes', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::customer.loan-application')
        ->set('amount', '5000000')
        ->assertSet('simulation.monthly_installment', 479166.67)
        ->set('tenor_months', '6')
        ->assertSet('simulation.monthly_installment', 895833.33);
});

test('loan submission shows a clear error when core rejects incomplete kyc', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getLoanProducts')->once()->andReturn([
        [
            'id' => 1,
            'name' => 'Kredit Multiguna',
            'min_amount' => 1000000,
            'max_amount' => 100000000,
            'min_tenor_months' => 6,
            'max_tenor_months' => 60,
            'interest_rate' => 1.25,
        ],
    ]);
    $gateway->shouldReceive('requiredDocuments')->once()->andReturn(['ktp', 'kk', 'slip_gaji']);
    $gateway->shouldReceive('getCustomerDocuments')->once()->andReturn([
        ['type' => 'ktp', 'name' => 'ktp.jpg'],
        ['type' => 'kk', 'name' => 'kk.pdf'],
        ['type' => 'slip_gaji', 'name' => 'slip-gaji.pdf'],
    ]);
    $gateway->shouldReceive('simulateInstallment')->andReturn([
        'monthly_installment' => 895833.33,
        'total_interest' => 375000,
        'total_payment' => 5375000,
        'tenor_months' => 6,
    ]);
    $gateway->shouldReceive('storeCustomerLoan')->once()->andThrow(
        new CoreGatewayException('Core request failed: 422', 422, [
            'message' => 'Verifikasi KYC belum lengkap.',
        ]),
    );

    app()->instance(CoreGateway::class, $gateway);

    $component = Livewire::test('pages::customer.loan-application')
        ->set('step', 3)
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->set('consent', true)
        ->call('submit')
        ->assertSet('needsOtp', true);

    $challengeId = $component->get('otpChallengeId');

    $component->set('otpCode', captureOtpCode($user->email))
        ->call('confirmAndSubmit')
        ->assertNoRedirect()
        ->assertSee('Pengajuan belum dapat dikirim')
        ->assertSee('Verifikasi KYC belum lengkap.');

    expect($component->get('submitError'))
        ->toContain('Verifikasi KYC belum lengkap.')
        ->toContain('Hubungi petugas bank')
        ->and($component->get('needsOtp'))->toBeFalse()
        ->and(OtpChallenge::query()->find($challengeId)?->isConsumed())->toBeTrue();
});
