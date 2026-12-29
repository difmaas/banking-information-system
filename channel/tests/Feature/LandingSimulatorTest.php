<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Livewire\LandingSimulator;
use Livewire\Livewire;
use Mockery;

test('landing simulator calculates the default installment from the first product', function () {
    Livewire::test(LandingSimulator::class)
        ->assertSet('productId', 1)
        ->assertSet('tenorMonths', 12)
        ->assertSet('simulation.monthly_installment', 958333.33)
        ->assertSee('Angsuran per bulan')
        ->assertSee('Simulasi bersifat estimasi');
});

test('landing simulator recalculates when amount and tenor change', function () {
    Livewire::test(LandingSimulator::class)
        ->call('setAmount', 25000000)
        ->call('setTenor', 24)
        ->assertSet('amount', '25000000')
        ->assertSet('tenorMonths', 24)
        ->assertSet('simulation.monthly_installment', 1354166.67);
});

test('landing simulator rejects an amount below the product minimum', function () {
    Livewire::test(LandingSimulator::class)
        ->set('amount', '500000')
        ->assertSet('simulation', [])
        ->assertSee('Nominal harus antara');
});

test('landing simulator shows a friendly message when the core gateway fails', function () {
    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getLoanProducts')
        ->once()
        ->andThrow(new CoreGatewayException('Core request failed', 502));

    app()->instance(CoreGateway::class, $gateway);

    Livewire::test(LandingSimulator::class)
        ->assertSet('products', [])
        ->assertSee('Simulasi belum dapat dimuat saat ini');
});

test('landing page renders the installment simulator', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Simulasi Angsuran')
        ->assertSee('Coba simulasi angsuran');
});
