<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('api pin status reports whether the customer has set a pin', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/v1/auth/pin')
        ->assertOk()
        ->assertJsonPath('data.has_pin', true)
        ->assertJsonPath('data.is_locked', false);
});

test('api pin setup validates current password and stores a hashed pin', function () {
    $user = User::factory()->withoutPin()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/auth/pin', [
        'current_password' => 'password',
        'pin' => '246810',
        'pin_confirmation' => '246810',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertCreated()
        ->assertJsonPath('data.has_pin', true);

    $user->refresh();

    expect(Hash::check('246810', (string) $user->pin_hash))->toBeTrue()
        ->and($user->pin_hash)->not->toBe('246810');
});

test('api pin setup rejects wrong password and weak pin', function () {
    $user = User::factory()->withoutPin()->create();
    Sanctum::actingAs($user);

    $this->postJson('/api/v1/auth/pin', [
        'current_password' => 'wrong-password',
        'pin' => '123456',
        'pin_confirmation' => '123456',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['current_password', 'pin']);

    expect($user->refresh()->pin_hash)->toBeNull();
});

test('api loan payment verifies pin and forwards only payment fields to core', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('payCustomerLoan')
        ->once()
        ->with($user->id, 12, ['amount' => 125000.0, 'installment_id' => 55])
        ->andReturn([
            'id' => 77,
            'reference' => 'CHN-TEST',
            'amount' => '125000.00',
            'status' => 'Aktif',
        ]);
    app()->instance(CoreGateway::class, $gateway);

    $this->postJson('/api/v1/loans/12/payments', [
        'installment_id' => 55,
        'amount' => 125000,
        'pin' => '654321',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertCreated()
        ->assertJsonPath('data.reference', 'CHN-TEST');
});

test('api loan payment rejects missing and invalid pin before calling core', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('payCustomerLoan')->never();
    app()->instance(CoreGateway::class, $gateway);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['pin']);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
        'pin' => '000000',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'PIN tidak valid.')
        ->assertJsonValidationErrors(['pin']);
});

test('api loan payment requires pin setup and locks after too many failures', function () {
    $user = User::factory()->withoutPin()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('payCustomerLoan')->never();
    app()->instance(CoreGateway::class, $gateway);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
        'pin' => '654321',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertStatus(409)
        ->assertJsonPath('message', 'PIN transaksi belum dibuat.');

    $lockedUser = User::factory()->create(['pin_failed_attempts' => 4]);
    Sanctum::actingAs($lockedUser);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
        'pin' => '000000',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertStatus(423)
        ->assertJsonValidationErrors(['pin']);

    expect($lockedUser->refresh()->isPinLocked())->toBeTrue();
});

test('api loan payoff quote and payoff require a valid pin for writes', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoanPayoffQuote')
        ->once()
        ->with($user->id, 12)
        ->andReturn([
            'loan_id' => 12,
            'principal' => 5000000,
            'accrued_interest' => 0,
            'penalty' => 0,
            'total' => 5000000,
        ]);
    $gateway->shouldReceive('payoffCustomerLoan')
        ->once()
        ->with($user->id, 12)
        ->andReturn([
            'id' => 88,
            'reference' => 'CHN-PAYOFF-TEST',
            'amount' => '5000000.00',
            'status' => 'Lunas',
        ]);
    app()->instance(CoreGateway::class, $gateway);

    $this->getJson('/api/v1/loans/12/payoff-quote')
        ->assertOk()
        ->assertJsonPath('data.total', 5000000);

    $this->postJson('/api/v1/loans/12/payoff', [
        'pin' => '654321',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertOk()
        ->assertJsonPath('data.status', 'Lunas');
});

test('api payment maps core rejection to the customer facing message', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('payCustomerLoan')
        ->once()
        ->andThrow(new CoreGatewayException('Core request failed: 422', 422, [
            'message' => 'Saldo rekening nasabah tidak mencukupi.',
        ]));
    app()->instance(CoreGateway::class, $gateway);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
        'pin' => '654321',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Saldo rekening nasabah tidak mencukupi.');
});

test('api loan payment validates and forwards selected installment ids to core', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('payCustomerLoan')
        ->once()
        ->with($user->id, 12, ['amount' => 210000.0, 'installment_ids' => [55, 56]])
        ->andReturn([
            'id' => 78,
            'reference' => 'CHN-MULTI-TEST',
            'amount' => '210000.00',
            'installment_numbers' => [1, 2],
            'status' => 'Aktif',
        ]);
    app()->instance(CoreGateway::class, $gateway);

    $this->postJson('/api/v1/loans/12/payments', [
        'installment_ids' => [55, 56],
        'amount' => 210000,
        'pin' => '654321',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertCreated()
        ->assertJsonPath('data.reference', 'CHN-MULTI-TEST')
        ->assertJsonPath('data.installment_numbers', [1, 2]);
});

test('api loan payment validates selected installment ids before verifying pin', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('payCustomerLoan')->never();
    app()->instance(CoreGateway::class, $gateway);

    $this->postJson('/api/v1/loans/12/payments', [
        'installment_ids' => [55, 55],
        'amount' => 210000,
        'pin' => '000000',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['installment_ids.0' => 'Pilihan angsuran tidak boleh duplikat.']);

    $this->postJson('/api/v1/loans/12/payments', [
        'installment_ids' => [],
        'amount' => 210000,
        'pin' => '654321',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['installment_ids']);
});
