<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

function requestTransactionOtp(object $test, User $user, string $path, array $data = []): array
{
    Mail::fake();

    $response = $test->postJson($path, $data, [
        'Idempotency-Key' => (string) Str::uuid(),
    ]);

    $response->assertOk()
        ->assertJsonStructure([
            'message',
            'data' => ['challenge_id', 'masked_email', 'expires_at', 'resend_after_seconds'],
        ]);

    return [
        'challenge_id' => (string) $response->json('data.challenge_id'),
        'otp_code' => captureOtpCode($user->email),
    ];
}

test('api loan payment verifies transaction OTP and forwards only payment fields to core', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $payload = ['installment_id' => 55, 'amount' => 125000];
    $otp = requestTransactionOtp($this, $user, '/api/v1/loans/12/payments/otp', $payload);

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
        ...$payload,
        'otp_challenge_id' => $otp['challenge_id'],
        'otp_code' => $otp['otp_code'],
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertCreated()
        ->assertJsonPath('data.reference', 'CHN-TEST');
});

test('api loan payment rejects missing and invalid OTP before calling core', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('payCustomerLoan')->never();
    app()->instance(CoreGateway::class, $gateway);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['otp_challenge_id', 'otp_code']);

    $otp = requestTransactionOtp($this, $user, '/api/v1/loans/12/payments/otp', [
        'amount' => 125000,
    ]);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
        'otp_challenge_id' => $otp['challenge_id'],
        'otp_code' => '000000',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Kode OTP tidak valid atau sudah kedaluwarsa.')
        ->assertJsonValidationErrors(['otp_code']);
});

test('api transaction OTP is bound to the payment payload and can only be used once', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('payCustomerLoan')
        ->once()
        ->with($user->id, 12, ['amount' => 125000.0])
        ->andReturn([
            'id' => 79,
            'reference' => 'CHN-OTP-BOUND',
            'amount' => '125000.00',
            'status' => 'Aktif',
        ]);
    app()->instance(CoreGateway::class, $gateway);

    $otp = requestTransactionOtp($this, $user, '/api/v1/loans/12/payments/otp', [
        'amount' => 125000,
    ]);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 130000,
        'otp_challenge_id' => $otp['challenge_id'],
        'otp_code' => $otp['otp_code'],
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['otp_code']);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
        'otp_challenge_id' => $otp['challenge_id'],
        'otp_code' => $otp['otp_code'],
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertCreated()
        ->assertJsonPath('data.reference', 'CHN-OTP-BOUND');

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
        'otp_challenge_id' => $otp['challenge_id'],
        'otp_code' => $otp['otp_code'],
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['otp_code']);
});

test('api loan payoff quote and payoff require a valid transaction OTP for writes', function () {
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

    $this->postJson('/api/v1/loans/12/payoff', [], [
        'Idempotency-Key' => (string) Str::uuid(),
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['otp_challenge_id', 'otp_code']);

    $otp = requestTransactionOtp($this, $user, '/api/v1/loans/12/payoff/otp');

    $this->postJson('/api/v1/loans/12/payoff', [
        'otp_challenge_id' => $otp['challenge_id'],
        'otp_code' => $otp['otp_code'],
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

    $otp = requestTransactionOtp($this, $user, '/api/v1/loans/12/payments/otp', [
        'amount' => 125000,
    ]);

    $this->postJson('/api/v1/loans/12/payments', [
        'amount' => 125000,
        'otp_challenge_id' => $otp['challenge_id'],
        'otp_code' => $otp['otp_code'],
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

    $payload = ['installment_ids' => [55, 56], 'amount' => 210000];
    $otp = requestTransactionOtp($this, $user, '/api/v1/loans/12/payments/otp', $payload);

    $this->postJson('/api/v1/loans/12/payments', [
        ...$payload,
        'otp_challenge_id' => $otp['challenge_id'],
        'otp_code' => $otp['otp_code'],
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertCreated()
        ->assertJsonPath('data.reference', 'CHN-MULTI-TEST')
        ->assertJsonPath('data.installment_numbers', [1, 2]);
});

test('api loan payment validates selected installment ids before verifying OTP', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('payCustomerLoan')->never();
    app()->instance(CoreGateway::class, $gateway);

    $this->postJson('/api/v1/loans/12/payments', [
        'installment_ids' => [55, 55],
        'amount' => 210000,
        'otp_challenge_id' => (string) Str::uuid(),
        'otp_code' => '000000',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['installment_ids.0' => 'Pilihan angsuran tidak boleh duplikat.']);

    $this->postJson('/api/v1/loans/12/payments', [
        'installment_ids' => [],
        'amount' => 210000,
        'otp_challenge_id' => (string) Str::uuid(),
        'otp_code' => '000000',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['installment_ids']);
});
