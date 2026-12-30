<?php

use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('rekening page shows balance and mutations', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('customer.account'))
        ->assertOk()
        ->assertSee('Rekening & Mutasi')
        ->assertSee('Bank Mitra')
        ->assertSee('880800000001')
        ->assertSee('Pembayaran Angsuran')
        ->assertSee('Pencairan Kredit');
});

test('account api returns balance and mutations', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/v1/me/account')
        ->assertOk()
        ->assertJsonPath('data.bank_name', 'Bank Mitra')
        ->assertJsonPath('data.account_number', '880800000001')
        ->assertJsonPath('data.mutations.0.type', 'payment');
});
