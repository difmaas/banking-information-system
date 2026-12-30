<?php

use App\Contracts\CoreGateway;
use App\Models\User;

test('nasabah can open customer portal pages', function (string $route) {
    $this->actingAs(User::factory()->create());

    $this->get(route($route))->assertOk();
})->with([
    'dashboard',
    'customer.account',
    'customer.profile',
    'customer.documents',
    'customer.credit-history',
    'customer.loans',
    'customer.loans.create',
    'customer.installments',
    'customer.payments',
]);

test('beranda does not show dense quick actions or profile summary', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Segera hadir')
        ->assertDontSee('Ringkasan profil');
});

test('navigation does not show account status', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Status akun');
});

test('beranda memuat stylesheet dan class BlatUI', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('stylesheet', false)
        ->assertSee('bg-card', false);
});

test('coming soon pages are no longer available', function (string $feature) {
    $this->actingAs(User::factory()->create());

    $this->get('/customer/fitur/'.$feature)->assertNotFound();
})->with([
    'transfer',
    'qris',
    'top-up',
    'tagihan',
    'kartu',
    'promo',
    'bantuan',
]);

test('portal navigation only shows active credit and account features', function () {
    $this->actingAs(User::factory()->create());

    $response = $this->get(route('dashboard'))->assertOk();

    foreach (['Beranda', 'Rekening', 'Pinjaman', 'Angsuran', 'Pembayaran', 'Riwayat Kredit', 'Pengaturan'] as $menu) {
        $response->assertSee($menu);
    }

    foreach (['Transfer', 'QRIS', 'Top Up', 'Tagihan', 'Kartu', 'Promo', 'Bantuan', 'Hubungi Kami', 'Cari', 'Notifikasi'] as $removed) {
        $response->assertDontSee($removed);
    }
});

test('settings navigation contains profile documents and security', function (string $route) {
    $this->actingAs(User::factory()->create());

    $this->get(route($route))
        ->assertOk()
        ->assertSee('Pengaturan')
        ->assertSee('Profil')
        ->assertSee('Dokumen')
        ->assertSee('Keamanan');
})->with([
    'customer.profile',
    'customer.documents',
]);

test('legacy profile and document urls redirect into settings', function () {
    $this->actingAs(User::factory()->create());

    $this->get('/customer/profile')->assertRedirect(route('customer.profile'));
    $this->get('/customer/documents')->assertRedirect(route('customer.documents'));
});

test('portal navigation is rendered as a top navbar instead of a sidebar', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-slot="portal-navbar"', false)
        ->assertSee('data-slot="sheet"', false)
        ->assertDontSee('data-slot="sidebar-provider"', false);
});

test('portal layout is light-only without a dark theme bootstrap', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('bis-theme', false)
        ->assertDontSee('window.BisTheme', false)
        ->assertDontSee('Ubah tema')
        ->assertDontSee('class="dark"', false);
});

test('dashboard prioritizes the next installment when one exists', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Angsuran berikutnya')
        ->assertSee('Lihat jadwal angsuran')
        ->assertSee('Jadwal terdekat');
});

test('dashboard directs customers without loans to apply for credit', function () {
    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerProfile')
        ->once()
        ->andReturn([
            'name' => 'Nasabah Baru',
            'email' => 'baru@example.com',
            'collectibility' => 'Lancar',
            'monthly_income' => 0,
        ]);
    $gateway->shouldReceive('getCustomerLoans')->once()->andReturn([]);
    $gateway->shouldReceive('getCustomerNotifications')->once()->andReturn([]);

    app()->instance(CoreGateway::class, $gateway);

    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Belum ada pinjaman')
        ->assertSee('Ajukan Kredit')
        ->assertDontSee('Angsuran berikutnya');
});

test('dashboard shows customer notifications', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Pemberitahuan')
        ->assertSee('Pengingat Angsuran')
        ->assertSee('Jatuh Tempo');
});

test('profile page masks the nik', function () {
    $user = User::factory()->create(['nik' => '3204012345678901']);

    $this->actingAs($user);

    $this->get(route('customer.profile'))
        ->assertOk()
        ->assertDontSee('3204012345678901')
        ->assertSee($user->maskedNik());
});

test('payment receipt page shows the reference', function () {
    $this->actingAs(User::factory()->create());

    $this->get(route('customer.payments.receipt', ['ref' => 'PAY-000001']))
        ->assertOk()
        ->assertSee('PAY-000001');
});

test('payment history and receipt show every installment paid in one transaction', function () {
    $this->actingAs(User::factory()->create());

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->twice()->andReturn([
        ['id' => 2, 'product' => 'Kredit Multiguna', 'amount' => 1200000],
    ]);
    $gateway->shouldReceive('getCustomerLoanPayments')->twice()->andReturn([
        [
            'id' => 20,
            'installment_number' => 1,
            'installment_numbers' => [1, 2],
            'type' => 'payment',
            'amount' => 210000.0,
            'principal_amount' => 180000.0,
            'interest_amount' => 25000.0,
            'penalty_amount' => 5000.0,
            'advance_amount' => 0.0,
            'paid_at' => '2026-12-10',
            'reference' => 'PAY-MULTI-TEST',
        ],
    ]);
    app()->instance(CoreGateway::class, $gateway);

    $this->get(route('customer.payments'))
        ->assertOk()
        ->assertSee('PAY-MULTI-TEST')
        ->assertSee('Angsuran ke-1, 2');

    $this->get(route('customer.payments.receipt', ['ref' => 'PAY-MULTI-TEST']))
        ->assertOk()
        ->assertSee('PAY-MULTI-TEST')
        ->assertSee('1, 2')
        ->assertSee('Pokok')
        ->assertSee('Bunga')
        ->assertSee('Denda')
        ->assertSee('Pembayaran Dimuka');
});
