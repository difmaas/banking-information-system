<?php

use App\Models\User;
use Livewire\Livewire;

test('nasabah can simulate and submit a loan application', function () {
    $this->withSession(['pin_verified_at' => now()->timestamp]);
    $this->actingAs(User::factory()->create());

    $component = Livewire::test('pages::customer.loan-application')
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->call('simulate')
        ->assertHasNoErrors()
        ->assertSet('simulation.monthly_installment', 895833.33);

    $component->call('submit')
        ->assertHasNoErrors()
        ->assertRedirect(route('customer.loans'));
});

test('loan submission is blocked when required documents are missing', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test('pages::customer.loan-application')
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->set('documents', [
            ['type' => 'ktp', 'name' => 'ktp.jpg', 'size' => 100],
        ]);

    expect($component->instance()->missingDocuments())->toBe(['kk', 'slip_gaji']);

    $component->call('submit')->assertHasNoErrors();
});

test('loan submission requires pin confirmation', function () {
    $this->actingAs(User::factory()->create());

    $component = Livewire::test('pages::customer.loan-application')
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->call('submit')
        ->assertSet('needsPin', true);

    $component->set('pin', '654321')
        ->call('confirmAndSubmit')
        ->assertHasNoErrors()
        ->assertRedirect(route('customer.loans'));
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

test('loan application review requires consent before submission', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test('pages::customer.loan-application')
        ->set('step', 3)
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->call('submit')
        ->assertHasErrors('consent')
        ->assertSet('needsPin', false)
        ->set('consent', true)
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSet('needsPin', true);
});

test('loan application review submits after consent and pin verification', function () {
    $this->withSession(['pin_verified_at' => now()->timestamp])->actingAs(User::factory()->create());

    Livewire::test('pages::customer.loan-application')
        ->set('step', 3)
        ->set('amount', '5000000')
        ->set('tenor_months', '6')
        ->set('purpose', 'Modal usaha')
        ->set('consent', true)
        ->call('submit')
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
