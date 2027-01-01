<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Models\CommunicationLog;
use App\Models\User;
use App\Services\CoreGateway\HttpCoreGateway;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function () {
    config([
        'services.core.driver' => 'http',
        'services.core.base_url' => 'http://localhost:8001',
        'services.core.service_token' => 'test-token',
        'services.core.hmac_secret' => 'test-secret',
    ]);

    app()->bind(CoreGateway::class, HttpCoreGateway::class);
});

test('http gateway sends signed request and forwards idempotency key', function () {
    Http::fake([
        'http://localhost:8001/api/internal/v1/customers/1' => Http::response([
            'id' => 1,
            'name' => 'Core User',
        ]),
    ]);

    request()->headers->set('Idempotency-Key', 'key-1');

    $profile = (new HttpCoreGateway)->getCustomerProfile(1);

    expect($profile['name'])->toBe('Core User');

    Http::assertSent(fn (HttpRequest $request): bool => $request->hasHeader('X-Service-Token', 'test-token')
        && $request->hasHeader('X-Timestamp')
        && $request->hasHeader('X-Signature')
        && $request->hasHeader('Idempotency-Key', 'key-1')
        && str_contains($request->url(), '/api/internal/v1/customers/1'));
});

test('http gateway fetches customer notifications from core', function () {
    Http::fake([
        'http://localhost:8001/api/internal/v1/customers/1/notifications' => Http::response([
            [
                'id' => 10,
                'loan_id' => 2,
                'status' => 'Jatuh Tempo',
                'title' => 'Pengingat Angsuran #1 - 2026-03-10',
                'message' => 'Angsuran jatuh tempo.',
                'read_at' => null,
                'created_at' => now()->toISOString(),
            ],
        ]),
    ]);

    $notifications = (new HttpCoreGateway)->getCustomerNotifications(1);

    expect($notifications)->toHaveCount(1)
        ->and($notifications[0]['status'])->toBe('Jatuh Tempo');

    Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), '/api/internal/v1/customers/1/notifications'));
});

test('http gateway forwards explicit idempotency keys for payment and payoff', function () {
    Http::fake([
        'http://localhost:8001/api/internal/v1/customers/1/loans/2/payments' => Http::response([
            'id' => 10,
            'reference' => 'CHN-TEST',
        ], 201),
        'http://localhost:8001/api/internal/v1/customers/1/loans/2/payoff' => Http::response([
            'id' => 11,
            'reference' => 'CHN-PAYOFF-TEST',
        ]),
        'http://localhost:8001/api/internal/v1/customers/1/loans/2/payoff-quote' => Http::response([
            'loan_id' => 2,
            'principal' => 100000,
            'accrued_interest' => 0,
            'penalty' => 0,
            'total' => 100000,
        ]),
    ]);

    $gateway = new HttpCoreGateway;
    $gateway->payCustomerLoan(1, 2, ['installment_id' => 3, 'amount' => 100000.0], 'payment-key');
    $gateway->payoffCustomerLoan(1, 2, 'payoff-key');
    $quote = $gateway->getCustomerLoanPayoffQuote(1, 2);

    expect($quote['total'])->toBe(100000);

    Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
        && str_ends_with($request->url(), '/customers/1/loans/2/payments')
        && $request->hasHeader('Idempotency-Key', 'payment-key')
        && (int) $request['installment_id'] === 3
        && (float) $request['amount'] === 100000.0);

    Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
        && str_ends_with($request->url(), '/customers/1/loans/2/payoff')
        && $request->hasHeader('Idempotency-Key', 'payoff-key'));

    Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'GET'
        && str_ends_with($request->url(), '/customers/1/loans/2/payoff-quote'));
});

test('http gateway forwards installment ids for multi-installment payment', function () {
    Http::fake([
        'http://localhost:8001/api/internal/v1/customers/1/loans/2/payments' => Http::response([
            'id' => 12,
            'reference' => 'CHN-MULTI-TEST',
            'installment_numbers' => [3, 4],
        ], 201),
    ]);

    $result = (new HttpCoreGateway)->payCustomerLoan(1, 2, [
        'installment_ids' => [3, 4],
        'amount' => 200000.0,
    ], 'multi-key');

    expect($result['installment_numbers'])->toBe([3, 4]);

    Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
        && str_ends_with($request->url(), '/customers/1/loans/2/payments')
        && $request->hasHeader('Idempotency-Key', 'multi-key')
        && $request['installment_ids'] === [3, 4]
        && ! isset($request['installment_id']));
});

test('http gateway maps core errors to CoreGatewayException', function () {
    Http::fake([
        'http://localhost:8001/api/internal/v1/customers/1' => Http::response([
            'message' => 'Not found',
        ], 404),
    ]);

    try {
        (new HttpCoreGateway)->getCustomerProfile(1);
        $this->fail('Expected CoreGatewayException was not thrown.');
    } catch (CoreGatewayException $exception) {
        expect($exception->status)->toBe(404)
            ->and($exception->payload['message'])->toBe('Not found');
    }
});

test('create customer payload contains channel user id and provided nik', function () {
    Http::fake([
        'http://localhost:8001/api/internal/v1/customers' => Http::response(['id' => 7], 201),
    ]);

    (new HttpCoreGateway)->createCustomer(7, [
        'nik' => '3204012345678903',
        'phone' => '081234567892',
        'name' => 'Nasabah Tujuh',
        'email' => 'tujuh@example.com',
    ]);

    Http::assertSent(fn (HttpRequest $request): bool => $request->method() === 'POST'
        && $request['channel_user_id'] === 7
        && $request['nik'] === '3204012345678903');

    $log = CommunicationLog::query()->firstOrFail();

    expect($log->request['nik'])->toBe('[redacted]')
        ->and($log->request['phone'])->toBe('[redacted]');
});

test('api login provisions the core customer after OTP verification', function () {
    Mail::fake();

    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    Http::fake([
        'http://localhost:8001/api/internal/v1/customers' => Http::response(['id' => $user->id], 201),
    ]);

    $challengeId = $this->postJson('/api/v1/auth/login', [
        'email' => $user->email,
        'password' => 'password',
    ])->assertOk()->json('data.challenge_id');

    $this->postJson('/api/v1/auth/login/otp/verify', [
        'challenge_id' => $challengeId,
        'otp_code' => captureOtpCode($user->email),
    ])->assertOk();

    Http::assertSent(fn (HttpRequest $request): bool => $request['channel_user_id'] === $user->id);
});

test('provision command backfills all existing users', function () {
    User::factory()->count(2)->create();

    Http::fake([
        'http://localhost:8001/api/internal/v1/customers' => Http::response(['id' => 1], 201),
    ]);

    $this->artisan('bis:provision-customers')->assertExitCode(0);

    Http::assertSentCount(2);
});
