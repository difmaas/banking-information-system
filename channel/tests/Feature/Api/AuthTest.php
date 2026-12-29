<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

test('api login returns token', function () {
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
            'data' => ['user', 'token'],
        ]);
});

test('api login accepts phone number', function () {
    $user = User::factory()->create([
        'phone' => '081234567890',
        'password' => Hash::make('password'),
    ]);

    $this->postJson('/api/v1/auth/login', [
        'email' => $user->phone,
        'password' => 'password',
    ])->assertOk()
        ->assertJsonPath('data.user.id', $user->id);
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
