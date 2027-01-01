<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

test('profile information and contact details can be updated', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::customer.profile')
        ->set('name', 'Test User')
        ->set('email', 'test@example.com')
        ->set('phone', '081234567890')
        ->set('address', 'Jl. Contoh No. 1, Medan')
        ->set('occupation', 'Karyawan Swasta')
        ->set('work_duration', '4')
        ->set('monthly_income', '7500000')
        ->set('monthly_expense', '2750000')
        ->call('updateProfile')
        ->assertHasNoErrors();

    $user->refresh();

    expect($user->name)->toBe('Test User')
        ->and($user->email)->toBe('test@example.com')
        ->and($user->phone)->toBe('081234567890')
        ->and($user->email_verified_at)->toBeNull();
});

test('email is stored in lowercase so the user can still log in', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::customer.profile')
        ->set('name', 'Test User')
        ->set('email', 'Test@Example.com')
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($user->refresh()->email)->toBe('test@example.com');

    $this->post(route('logout'));

    Mail::fake();

    $this->post(route('login.store'), [
        'email' => 'Test@Example.com',
        'password' => 'password',
    ])->assertRedirect(route('login.otp.show'));

    $this->assertGuest();

    $this->post(route('login.otp.verify'), [
        'otp_code' => captureOtpCode($user->email),
    ])->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
});

test('email must be unique regardless of case', function () {
    User::factory()->create(['email' => 'taken@example.com']);

    $this->actingAs(User::factory()->create());

    Livewire::test('pages::customer.profile')
        ->set('name', 'Test User')
        ->set('email', 'Taken@Example.com')
        ->call('updateProfile')
        ->assertHasErrors(['email']);
});

test('email verification status is unchanged when email address is unchanged', function () {
    $user = User::factory()->create();

    $this->actingAs($user);

    Livewire::test('pages::customer.profile')
        ->set('name', 'Test User')
        ->set('email', $user->email)
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('profile data is synced to core before the channel user is updated', function () {
    $user = User::factory()->create();
    $payload = [
        'name' => 'Test User',
        'email' => 'new@example.com',
        'phone' => '081298765432',
        'address' => 'Jl. Medan Baru',
        'occupation' => 'Karyawan Swasta',
        'work_duration' => '4',
        'monthly_income' => '7500000',
        'monthly_expense' => '2750000',
    ];

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerProfile')
        ->once()
        ->andReturn(array_merge([
            'collectibility' => 'Lancar',
            'nik' => $user->nik,
        ], $payload));
    $gateway->shouldReceive('createCustomer')
        ->once()
        ->with($user->id, Mockery::type('array'))
        ->andReturn(['id' => $user->id]);
    $gateway->shouldReceive('updateCustomerProfile')
        ->once()
        ->with($user->id, $payload)
        ->andReturn(array_merge([
            'collectibility' => 'Lancar',
            'nik' => $user->nik,
        ], $payload));

    app()->instance(CoreGateway::class, $gateway);

    $this->actingAs($user);

    Livewire::test('pages::customer.profile')
        ->set($payload)
        ->call('updateProfile')
        ->assertHasNoErrors();

    expect($user->refresh())
        ->name->toBe('Test User')
        ->email->toBe('new@example.com')
        ->phone->toBe('081298765432');
});

test('channel user is not updated when core rejects the profile update', function () {
    $user = User::factory()->create();
    $originalName = $user->name;
    $originalEmail = $user->email;
    $originalPhone = $user->phone;

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerProfile')
        ->once()
        ->andReturn([
            'name' => $originalName,
            'email' => $originalEmail,
            'phone' => $originalPhone,
            'address' => 'Jl. Awal',
            'occupation' => 'Karyawan',
            'work_duration' => 4,
            'monthly_income' => 5000000,
            'monthly_expense' => 2000000,
            'collectibility' => 'Lancar',
            'nik' => $user->nik,
        ]);
    $gateway->shouldReceive('createCustomer')
        ->once()
        ->andReturn(['id' => $user->id]);
    $gateway->shouldReceive('updateCustomerProfile')
        ->once()
        ->andThrow(new CoreGatewayException('Core request failed: 422', 422, [
            'errors' => ['email' => ['Email sudah digunakan.']],
        ]));

    app()->instance(CoreGateway::class, $gateway);

    $this->actingAs($user);

    Livewire::test('pages::customer.profile')
        ->set('name', 'Test User')
        ->set('email', 'taken@example.com')
        ->call('updateProfile')
        ->assertHasErrors(['email']);

    expect($user->refresh())
        ->name->toBe($originalName)
        ->email->toBe($originalEmail)
        ->phone->toBe($originalPhone);
});

test('core validation errors for contact fields are mapped to the matching field', function () {
    $user = User::factory()->create();

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerProfile')
        ->once()
        ->andReturn([
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => 'Jl. Awal',
            'occupation' => 'Karyawan',
            'work_duration' => 4,
            'monthly_income' => 5000000,
            'monthly_expense' => 2000000,
            'collectibility' => 'Lancar',
            'nik' => $user->nik,
        ]);
    $gateway->shouldReceive('createCustomer')
        ->once()
        ->andReturn(['id' => $user->id]);
    $gateway->shouldReceive('updateCustomerProfile')
        ->once()
        ->andThrow(new CoreGatewayException('Core request failed: 422', 422, [
            'errors' => ['phone' => ['Nomor telepon tidak valid.']],
        ]));

    app()->instance(CoreGateway::class, $gateway);

    $this->actingAs($user);

    Livewire::test('pages::customer.profile')
        ->set('phone', '081299999999')
        ->call('updateProfile')
        ->assertHasErrors(['phone']);
});
