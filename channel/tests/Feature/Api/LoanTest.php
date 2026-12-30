<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Models\IdempotencyKey;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('idempotency key replays the original response', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $payload = [
        'product_id' => 1,
        'amount' => 5000000,
        'tenor_months' => 12,
        'purpose' => 'Modal usaha',
    ];
    $headers = ['Idempotency-Key' => (string) Str::uuid()];

    $first = $this->postJson('/api/v1/loans', $payload, $headers);
    $second = $this->postJson('/api/v1/loans', $payload, $headers);

    $first->assertCreated();
    $second->assertCreated()
        ->assertHeader('Idempotent-Replay', 'true');

    expect($second->json('data.id'))->toBe($first->json('data.id'));
});

test('api loan application returns the core kyc rejection message', function () {
    Sanctum::actingAs(User::factory()->create());

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('storeCustomerLoan')->once()->andThrow(
        new CoreGatewayException('Core request failed: 422', 422, [
            'message' => 'Verifikasi KYC belum lengkap.',
        ]),
    );
    app()->instance(CoreGateway::class, $gateway);

    $this->postJson('/api/v1/loans', [
        'product_id' => 1,
        'amount' => 5000000,
        'tenor_months' => 12,
        'purpose' => 'Modal usaha',
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertStatus(422)
        ->assertJsonPath('message', 'Verifikasi KYC belum lengkap.');
});

test('api loan application requires purpose', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/loans', [
        'product_id' => 1,
        'amount' => 5000000,
        'tenor_months' => 12,
    ], ['Idempotency-Key' => (string) Str::uuid()])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['purpose']);
});

test('api loan detail exposes purpose and status timeline', function () {
    Sanctum::actingAs(User::factory()->create());

    $response = $this->getJson('/api/v1/loans/1')
        ->assertOk()
        ->assertJsonPath('data.purpose', 'Kebutuhan modal usaha')
        ->assertJsonPath('data.timeline.0.key', 'diajukan');

    expect($response->json('data.timeline'))->toHaveCount(6);
});

test('api writes require an idempotency key header', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->postJson('/api/v1/loans', [
        'product_id' => 1,
        'amount' => 5000000,
        'tenor_months' => 12,
        'purpose' => 'Modal usaha',
    ])
        ->assertStatus(400)
        ->assertJsonPath('message', 'Idempotency-Key header is required.');
});

test('expired idempotency key is not replayed', function () {
    $user = User::factory()->create();
    Sanctum::actingAs($user);

    $payload = [
        'product_id' => 1,
        'amount' => 5000000,
        'tenor_months' => 12,
        'purpose' => 'Modal usaha',
    ];
    $headers = ['Idempotency-Key' => (string) Str::uuid()];

    $this->postJson('/api/v1/loans', $payload, $headers)->assertCreated();

    IdempotencyKey::query()->update(['expires_at' => now()->subMinute()]);

    $second = $this->postJson('/api/v1/loans', $payload, $headers);

    $second->assertCreated();
    expect($second->headers->get('Idempotent-Replay'))->toBeNull()
        ->and(IdempotencyKey::query()->where('user_id', $user->id)->firstOrFail()->expires_at->isFuture())->toBeTrue();
});
