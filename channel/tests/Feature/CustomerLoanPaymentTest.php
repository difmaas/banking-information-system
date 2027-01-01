<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Models\OtpChallenge;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Mockery;

function livewireInstallmentsFixture(): array
{
    return [
        ['id' => 42, 'status' => 'Aktif', 'product' => 'Kredit Multiguna', 'amount' => 1200000],
        ['id' => 43, 'status' => 'Lunas', 'product' => 'Kredit Lama', 'amount' => 500000],
    ];
}

function livewireInstallmentRows(): array
{
    return [
        ['id' => 7, 'number' => 1, 'due_date' => '2026-12-01', 'amount' => 110000, 'remaining_amount' => 100000, 'total_outstanding' => 100000, 'penalty_outstanding' => 1500, 'days_past_due' => 12, 'is_overdue' => true, 'status' => 'Belum Lunas'],
        ['id' => 8, 'number' => 2, 'due_date' => '2027-01-01', 'amount' => 110000, 'remaining_amount' => 110000, 'total_outstanding' => 110000, 'penalty_outstanding' => 0, 'days_past_due' => 0, 'is_overdue' => false, 'status' => 'Belum Lunas'],
        ['id' => 9, 'number' => 3, 'due_date' => '2027-02-01', 'amount' => 110000, 'remaining_amount' => 0, 'total_outstanding' => 0, 'status' => 'Lunas'],
    ];
}

test('customer can pay an installment from the web portal with OTP confirmation', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->twice()->with($user->id)->andReturn(livewireInstallmentsFixture());
    $gateway->shouldReceive('getCustomerLoanInstallments')->twice()->with($user->id, 42)->andReturn(livewireInstallmentRows());
    $gateway->shouldReceive('getCustomerAccount')->once()->with($user->id)->andReturn([
        'account_number' => '000001234567',
        'balance' => 250000,
    ]);
    $gateway->shouldReceive('payCustomerLoan')
        ->once()
        ->with(
            $user->id,
            42,
            ['amount' => 100000.0, 'installment_ids' => [7]],
            Mockery::on(fn ($key): bool => is_string($key) && Str::isUuid($key)),
        )
        ->andReturn([
            'id' => 90,
            'reference' => 'CHN-WEB-TEST',
            'amount' => '100000.00',
            'installment_numbers' => [1],
            'status' => 'Aktif',
        ]);
    app()->instance(CoreGateway::class, $gateway);

    $component = Livewire::test('pages::customer.installments')
        ->call('openPaymentModal', 7)
        ->assertSet('showPaymentModal', true)
        ->assertSet('paymentAmount', '100000')
        ->assertSet('selectedInstallmentIds', [7])
        ->assertSee('Rp 250.000,00')
        ->assertSee('Terlambat 12 hari')
        ->assertSee('Denda Rp 1.500,00')
        ->assertSee('Terdapat tunggakan hingga 12 hari.')
        ->set('paymentAmount', '50000')
        ->assertSee('Minimal pembayaran angsuran Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000.')
        ->set('paymentAmount', '150000')
        ->assertSee('saldo di muka')
        ->set('paymentAmount', '50000')
        ->call('fillFullInstallmentAmount')
        ->assertSet('paymentAmount', '100000');

    $component->call('requestPaymentOtp')
        ->assertHasNoErrors()
        ->assertSet('otpChallengeId', fn (string $id): bool => Str::isUuid($id))
        ->assertDispatched('toast');

    $component->set('otpCode', captureOtpCode($user->email))
        ->call('submitPayment')
        ->assertHasNoErrors()
        ->assertSet('showPaymentModal', false)
        ->assertSet('lastPayment.reference', 'CHN-WEB-TEST')
        ->assertSee('Pembayaran berhasil dicatat')
        ->assertSee('CHN-WEB-TEST')
        ->assertSee('Angsuran dibayar: ke-1')
        ->assertDispatched('toast');
});

test('customer web payment rejects a wrong OTP without calling core', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->once()->with($user->id)->andReturn(livewireInstallmentsFixture());
    $gateway->shouldReceive('getCustomerLoanInstallments')->once()->with($user->id, 42)->andReturn(livewireInstallmentRows());
    $gateway->shouldReceive('getCustomerAccount')->once()->with($user->id)->andReturn([
        'account_number' => '000001234567',
        'balance' => 250000,
    ]);
    $gateway->shouldReceive('payCustomerLoan')->never();
    app()->instance(CoreGateway::class, $gateway);

    $component = Livewire::test('pages::customer.installments')
        ->call('openPaymentModal', 7)
        ->call('requestPaymentOtp')
        ->assertHasNoErrors()
        ->set('otpCode', '000000')
        ->call('submitPayment')
        ->assertHasErrors(['otpCode'])
        ->assertSet('showPaymentModal', true)
        ->assertSet('paymentError', '')
        ->assertSet('otpCode', '');

    expect(OtpChallenge::query()->first()?->attempts)->toBe(1);
});

test('customer web payment shows core rejection and rotates the idempotency key', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->once()->with($user->id)->andReturn(livewireInstallmentsFixture());
    $gateway->shouldReceive('getCustomerLoanInstallments')->once()->with($user->id, 42)->andReturn(livewireInstallmentRows());
    $gateway->shouldReceive('getCustomerAccount')->once()->with($user->id)->andReturn([
        'account_number' => '000001234567',
        'balance' => 10000,
    ]);
    $gateway->shouldReceive('payCustomerLoan')
        ->once()
        ->andThrow(new CoreGatewayException('Core request failed: 422', 422, [
            'message' => 'Saldo rekening nasabah tidak mencukupi.',
        ]));
    app()->instance(CoreGateway::class, $gateway);

    $component = Livewire::test('pages::customer.installments')
        ->call('openPaymentModal', 7);

    $originalKey = $component->get('paymentIdempotencyKey');

    $component->call('requestPaymentOtp')->assertHasNoErrors();

    $component->set('otpCode', captureOtpCode($user->email))
        ->call('submitPayment')
        ->assertHasNoErrors()
        ->assertSet('showPaymentModal', true)
        ->assertSet('paymentError', 'Saldo rekening nasabah tidak mencukupi.')
        ->assertSet('otpChallengeId', '')
        ->assertSee('Saldo rekening nasabah tidak mencukupi.')
        ->assertDispatched('toast');

    expect($component->get('paymentIdempotencyKey'))->not->toBe($originalKey);
});

test('customer can request and submit a full payoff from the web portal', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->twice()->with($user->id)->andReturn(livewireInstallmentsFixture());
    $gateway->shouldReceive('getCustomerLoanInstallments')->twice()->with($user->id, 42)->andReturn(livewireInstallmentRows());
    $gateway->shouldReceive('getCustomerLoanPayoffQuote')->once()->with($user->id, 42)->andReturn([
        'loan_id' => 42,
        'principal' => 950000,
        'accrued_interest' => 50000,
        'penalty' => 0,
        'total' => 1000000,
    ]);
    $gateway->shouldReceive('getCustomerAccount')->once()->with($user->id)->andReturn([
        'account_number' => '000001234567',
        'balance' => 2000000,
    ]);
    $gateway->shouldReceive('payoffCustomerLoan')
        ->once()
        ->with($user->id, 42, Mockery::on(fn ($key): bool => is_string($key) && Str::isUuid($key)))
        ->andReturn([
            'id' => 91,
            'reference' => 'CHN-PAYOFF-WEB-TEST',
            'amount' => '1000000.00',
            'status' => 'Lunas',
        ]);
    app()->instance(CoreGateway::class, $gateway);

    $component = Livewire::test('pages::customer.installments')
        ->call('openPayoffModal')
        ->assertSet('paymentMode', 'payoff')
        ->assertSet('showPaymentModal', true)
        ->assertSet('paymentAmount', '1000000')
        ->assertSee('Total pelunasan')
        ->assertSee('Rp 1.000.000,00');

    $component->call('requestPaymentOtp')->assertHasNoErrors();

    $component->set('otpCode', captureOtpCode($user->email))
        ->call('submitPayment')
        ->assertHasNoErrors()
        ->assertSet('showPaymentModal', false)
        ->assertSet('lastPayment.reference', 'CHN-PAYOFF-WEB-TEST')
        ->assertSee('CHN-PAYOFF-WEB-TEST')
        ->assertDispatched('toast');
});

test('payoff modal warns when the account balance is insufficient', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->once()->with($user->id)->andReturn(livewireInstallmentsFixture());
    $gateway->shouldReceive('getCustomerLoanInstallments')->once()->with($user->id, 42)->andReturn(livewireInstallmentRows());
    $gateway->shouldReceive('getCustomerLoanPayoffQuote')->once()->with($user->id, 42)->andReturn([
        'loan_id' => 42,
        'principal' => 1450000,
        'accrued_interest' => 50000,
        'penalty' => 0,
        'total' => 1500000,
    ]);
    $gateway->shouldReceive('getCustomerAccount')->once()->with($user->id)->andReturn([
        'account_number' => '000001234567',
        'balance' => 1000000,
    ]);
    $gateway->shouldReceive('payoffCustomerLoan')->never();
    app()->instance(CoreGateway::class, $gateway);

    Livewire::test('pages::customer.installments')
        ->call('openPayoffModal')
        ->assertSee('Saldo rekening belum mencukupi untuk pelunasan ini.');
});

test('paid installments cannot open the payment modal', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->once()->with($user->id)->andReturn(livewireInstallmentsFixture());
    $gateway->shouldReceive('getCustomerLoanInstallments')->once()->with($user->id, 42)->andReturn(livewireInstallmentRows());
    app()->instance(CoreGateway::class, $gateway);

    Livewire::test('pages::customer.installments')
        ->call('openPaymentModal', 9)
        ->assertSet('showPaymentModal', false);
});

test('customer can select multiple oldest installments and pay them together', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->twice()->with($user->id)->andReturn(livewireInstallmentsFixture());
    $gateway->shouldReceive('getCustomerLoanInstallments')->twice()->with($user->id, 42)->andReturn(livewireInstallmentRows());
    $gateway->shouldReceive('getCustomerAccount')->once()->with($user->id)->andReturn([
        'account_number' => '000001234567',
        'balance' => 500000,
    ]);
    $gateway->shouldReceive('payCustomerLoan')
        ->once()
        ->with(
            $user->id,
            42,
            ['amount' => 210000.0, 'installment_ids' => [7, 8]],
            Mockery::on(fn ($key): bool => is_string($key) && Str::isUuid($key)),
        )
        ->andReturn([
            'id' => 92,
            'reference' => 'CHN-MULTI-WEB-TEST',
            'amount' => '210000.00',
            'installment_numbers' => [1, 2],
            'status' => 'Aktif',
        ]);
    app()->instance(CoreGateway::class, $gateway);

    $component = Livewire::test('pages::customer.installments')
        ->call('openPaymentModal', 8)
        ->assertSet('installmentCount', 2)
        ->assertSet('selectedInstallmentIds', [7, 8])
        ->assertSet('paymentAmount', '210000')
        ->assertSee('Angsuran ke-1 sampai ke-2')
        ->assertSee('2 angsuran dipilih')
        ->set('installmentCount', 1)
        ->assertSet('selectedInstallmentIds', [7])
        ->assertSet('paymentAmount', '100000')
        ->set('installmentCount', 2)
        ->assertSet('selectedInstallmentIds', [7, 8])
        ->assertSet('paymentAmount', '210000');

    $component->call('requestPaymentOtp')->assertHasNoErrors();

    $component->set('otpCode', captureOtpCode($user->email))
        ->call('submitPayment')
        ->assertHasNoErrors()
        ->assertSet('showPaymentModal', false)
        ->assertSet('lastPayment.reference', 'CHN-MULTI-WEB-TEST')
        ->assertSet('lastPayment.installment_numbers', [1, 2])
        ->assertSee('Angsuran dibayar: ke-1, 2')
        ->assertDispatched('toast');
});

test('customer web payment enforces the minimum payment before requesting OTP or calling core', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->once()->with($user->id)->andReturn(livewireInstallmentsFixture());
    $gateway->shouldReceive('getCustomerLoanInstallments')->once()->with($user->id, 42)->andReturn(livewireInstallmentRows());
    $gateway->shouldReceive('getCustomerAccount')->once()->with($user->id)->andReturn([
        'account_number' => '000001234567',
        'balance' => 500000,
    ]);
    $gateway->shouldReceive('payCustomerLoan')->never();
    app()->instance(CoreGateway::class, $gateway);

    Livewire::test('pages::customer.installments')
        ->call('openPaymentModal', 7)
        ->set('paymentAmount', '99999')
        ->call('requestPaymentOtp')
        ->assertHasErrors(['paymentAmount'])
        ->assertSee('Minimal pembayaran angsuran adalah Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000.')
        ->assertSet('showPaymentModal', true)
        ->assertSet('paymentError', '')
        ->assertSet('otpChallengeId', '');

    expect(OtpChallenge::query()->count())->toBe(0);
    Mail::assertNothingSent();
});

test('customer can settle a selected installment below the minimum when it is the full remaining bill', function () {
    Mail::fake();

    $user = User::factory()->create();
    $this->actingAs($user);

    $rows = [
        ['id' => 7, 'number' => 1, 'due_date' => '2027-01-01', 'amount' => 80000, 'remaining_amount' => 80000, 'total_outstanding' => 80000, 'penalty_outstanding' => 0, 'days_past_due' => 0, 'is_overdue' => false, 'status' => 'Belum Lunas'],
    ];

    $gateway = Mockery::mock(CoreGateway::class);
    $gateway->shouldReceive('getCustomerLoans')->twice()->with($user->id)->andReturn(livewireInstallmentsFixture());
    $gateway->shouldReceive('getCustomerLoanInstallments')->twice()->with($user->id, 42)->andReturn($rows);
    $gateway->shouldReceive('getCustomerAccount')->once()->with($user->id)->andReturn([
        'account_number' => '000001234567',
        'balance' => 500000,
    ]);
    $gateway->shouldReceive('payCustomerLoan')
        ->once()
        ->with(
            $user->id,
            42,
            ['amount' => 80000.0, 'installment_ids' => [7]],
            Mockery::on(fn ($key): bool => is_string($key) && Str::isUuid($key)),
        )
        ->andReturn([
            'id' => 93,
            'reference' => 'CHN-FULL-SMALL-TEST',
            'amount' => '80000.00',
            'installment_numbers' => [1],
            'status' => 'Aktif',
        ]);
    app()->instance(CoreGateway::class, $gateway);

    $component = Livewire::test('pages::customer.installments')
        ->call('openPaymentModal', 7)
        ->assertSet('paymentAmount', '80000');

    $component->call('requestPaymentOtp')->assertHasNoErrors();

    $component->set('otpCode', captureOtpCode($user->email))
        ->call('submitPayment')
        ->assertHasNoErrors()
        ->assertSet('showPaymentModal', false)
        ->assertSet('lastPayment.reference', 'CHN-FULL-SMALL-TEST');
});
