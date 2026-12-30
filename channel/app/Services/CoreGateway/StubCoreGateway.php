<?php

namespace App\Services\CoreGateway;

use App\Contracts\CoreGateway;

class StubCoreGateway implements CoreGateway
{
    public function createCustomer(int $customerId, array $data): array
    {
        return $this->getCustomerProfile($customerId);
    }

    public function getCustomerProfile(int $customerId): array
    {
        return [
            'id' => $customerId,
            'nik' => '3204'.str_pad((string) $customerId, 12, '0', STR_PAD_LEFT),
            'name' => 'Nasabah Demo',
            'email' => 'nasabah@bis.test',
            'phone' => '081234567890',
            'address' => 'Jl. Contoh No. 1, Medan',
            'occupation' => 'Karyawan Swasta',
            'work_duration' => 4,
            'monthly_income' => 7500000,
            'monthly_expense' => 2750000,
            'collectibility' => 'Lancar',
        ];
    }

    public function updateCustomerProfile(int $customerId, array $data): array
    {
        return array_merge($this->getCustomerProfile($customerId), $data);
    }

    public function getCustomerDocuments(int $customerId): array
    {
        return [
            [
                'id' => 1,
                'type' => 'ktp',
                'name' => 'ktp.jpg',
                'size' => 245760,
                'uploaded_at' => now()->subDays(3)->toISOString(),
            ],
            [
                'id' => 2,
                'type' => 'kk',
                'name' => 'kk.pdf',
                'size' => 512000,
                'uploaded_at' => now()->subDays(2)->toISOString(),
            ],
            [
                'id' => 3,
                'type' => 'slip_gaji',
                'name' => 'slip-gaji.pdf',
                'size' => 180000,
                'uploaded_at' => now()->subDay()->toISOString(),
            ],
        ];
    }

    public function storeCustomerDocument(int $customerId, array $data): array
    {
        return array_merge([
            'id' => rand(100, 999),
            'uploaded_at' => now()->toISOString(),
        ], $data);
    }

    public function getCustomerNotifications(int $customerId): array
    {
        return [
            [
                'id' => 1,
                'loan_id' => 1,
                'status' => 'Jatuh Tempo',
                'title' => 'Pengingat Angsuran #1 - '.now()->addDays(2)->toDateString(),
                'message' => 'Angsuran ke-1 sebesar Rp 1.354.167 jatuh tempo dalam 2 hari.',
                'read_at' => null,
                'created_at' => now()->toISOString(),
            ],
        ];
    }

    public function getCustomerCreditHistory(int $customerId): array
    {
        return [
            [
                'id' => 1,
                'institution' => 'Bank Contoh',
                'loan_type' => 'Kredit Multiguna',
                'amount' => 15000000,
                'status' => 'Lunas',
                'date' => now()->subMonths(18)->toDateString(),
            ],
            [
                'id' => 2,
                'institution' => 'Koperasi Contoh',
                'loan_type' => 'Pinjaman Konsumtif',
                'amount' => 5000000,
                'status' => 'Lunas',
                'date' => now()->subMonths(8)->toDateString(),
            ],
        ];
    }

    public function getCustomerAccount(int $customerId): array
    {
        return [
            'bank_name' => 'Bank Mitra',
            'account_number' => '8808'.str_pad((string) $customerId, 8, '0', STR_PAD_LEFT),
            'account_holder_name' => 'Nasabah Demo',
            'balance' => 10354166.70,
            'mutations' => [
                [
                    'id' => 6,
                    'reference' => 'TF-PAY-5',
                    'type' => 'payment',
                    'type_label' => 'Pembayaran Angsuran',
                    'direction' => 'out',
                    'direction_label' => 'Keluar',
                    'amount' => 1354166.66,
                    'balance_after' => 10354166.70,
                    'description' => 'Pembayaran kredit #1 dari rekening nasabah.',
                    'loan_id' => 1,
                    'payment_id' => 5,
                    'transferred_at' => now()->subMonths(1)->toISOString(),
                ],
                [
                    'id' => 5,
                    'reference' => 'TF-PAY-4',
                    'type' => 'payment',
                    'type_label' => 'Pembayaran Angsuran',
                    'direction' => 'out',
                    'direction_label' => 'Keluar',
                    'amount' => 1354166.66,
                    'balance_after' => 11708333.36,
                    'description' => 'Pembayaran kredit #1 dari rekening nasabah.',
                    'loan_id' => 1,
                    'payment_id' => 4,
                    'transferred_at' => now()->subMonths(2)->toISOString(),
                ],
                [
                    'id' => 1,
                    'reference' => 'TF-DISB-1',
                    'type' => 'disbursement',
                    'type_label' => 'Pencairan Kredit',
                    'direction' => 'in',
                    'direction_label' => 'Masuk',
                    'amount' => 25000000,
                    'balance_after' => 25000000,
                    'description' => 'Pencairan kredit #1 ke rekening nasabah.',
                    'loan_id' => 1,
                    'payment_id' => null,
                    'transferred_at' => now()->subMonths(6)->toISOString(),
                ],
            ],
        ];
    }

    public function getLoanProducts(): array
    {
        return [
            [
                'id' => 1,
                'code' => 'KM-01',
                'name' => 'Kredit Multiguna',
                'description' => 'Kredit konsumtif dengan jaminan gaji atau deposito.',
                'min_amount' => 1000000,
                'max_amount' => 100000000,
                'min_tenor_months' => 6,
                'max_tenor_months' => 60,
                'interest_rate' => 1.25,
            ],
        ];
    }

    public function requiredDocuments(): array
    {
        return ['ktp', 'kk', 'slip_gaji'];
    }

    public function simulateInstallment(int $productId, float $amount, int $tenorMonths): array
    {
        $product = collect($this->getLoanProducts())->firstWhere('id', $productId);
        $rate = (float) ($product['interest_rate'] ?? 0);
        $monthly = round(($amount + ($amount * $rate / 100 * $tenorMonths)) / $tenorMonths, 2);
        $total = round($monthly * $tenorMonths, 2);

        return [
            'product_id' => $productId,
            'product_name' => $product['name'] ?? 'Produk Kredit',
            'amount' => $amount,
            'tenor_months' => $tenorMonths,
            'interest_rate' => $rate,
            'monthly_installment' => $monthly,
            'total_interest' => round($total - $amount, 2),
            'total_payment' => $total,
        ];
    }

    public function getCustomerLoans(int $customerId): array
    {
        return [
            [
                'id' => 1,
                'product' => 'Kredit Multiguna',
                'amount' => 25000000,
                'tenor_months' => 24,
                'purpose' => 'Kebutuhan modal usaha',
                'status' => 'Aktif',
                'outstanding' => 19791666.70,
                'accrued_interest' => 0,
                'penalty_outstanding' => 0,
                'advance_balance' => 0,
                'days_past_due' => 0,
                'collectibility' => 'Lancar',
                'disbursed_at' => now()->subMonths(6)->toDateString(),
            ],
        ];
    }

    public function storeCustomerLoan(int $customerId, array $data): array
    {
        return array_merge([
            'id' => rand(100, 999),
            'status' => 'Diajukan',
            'customer_id' => $customerId,
            'created_at' => now()->toISOString(),
        ], $data);
    }

    public function getCustomerLoan(int $customerId, int $loanId): array
    {
        return [
            'id' => $loanId,
            'customer_id' => $customerId,
            'product' => 'Kredit Multiguna',
            'amount' => 25000000,
            'tenor_months' => 24,
            'purpose' => 'Kebutuhan modal usaha',
            'status' => 'Aktif',
            'outstanding' => 19791666.70,
            'accrued_interest' => 0,
            'penalty_outstanding' => 0,
            'advance_balance' => 0,
            'days_past_due' => 0,
            'collectibility' => 'Lancar',
            'interest_rate' => 1.25,
            'applied_at' => now()->subMonths(7)->toDateString(),
            'approved_at' => now()->subMonths(7)->toDateString(),
            'disbursed_at' => now()->subMonths(6)->toDateString(),
            'rejection_reason' => null,
            'timeline' => [
                ['key' => 'diajukan', 'label' => 'Diajukan', 'state' => 'done', 'at' => now()->subMonths(7)->toISOString(), 'note' => null],
                ['key' => 'verifikasi', 'label' => 'Verifikasi Awal', 'state' => 'done', 'at' => now()->subMonths(7)->toISOString(), 'note' => null],
                ['key' => 'analisis', 'label' => 'Analisis Kelayakan', 'state' => 'done', 'at' => now()->subMonths(7)->toISOString(), 'note' => 'Layak'],
                ['key' => 'persetujuan', 'label' => 'Persetujuan', 'state' => 'done', 'at' => now()->subMonths(7)->toISOString(), 'note' => null],
                ['key' => 'akad', 'label' => 'Akad', 'state' => 'done', 'at' => now()->subMonths(6)->toISOString(), 'note' => null],
                ['key' => 'dicairkan', 'label' => 'Dicairkan', 'state' => 'done', 'at' => now()->subMonths(6)->toISOString(), 'note' => null],
            ],
        ];
    }

    public function getCustomerLoanInstallments(int $customerId, int $loanId): array
    {
        $tenor = 24;
        $amountCents = 25000000 * 100;
        $principalCents = intdiv($amountCents, $tenor);
        $remainderCents = $amountCents % $tenor;
        $interest = round(25000000 * 1.25 / 100, 2);

        return collect(range(1, $tenor))->map(function (int $number) use ($tenor, $principalCents, $remainderCents, $interest): array {
            $principal = ($principalCents + ($number === $tenor ? $remainderCents : 0)) / 100;
            $dueDate = now()->subMonths(6)->addMonths($number)->startOfDay();
            $paid = $number <= 5;
            $overdueDays = ! $paid && $dueDate->lt(today())
                ? (int) $dueDate->diffInDays(today())
                : 0;

            return [
                'id' => $number,
                'number' => $number,
                'due_date' => $dueDate->toDateString(),
                'amount' => round($principal + $interest, 2),
                'principal' => round($principal, 2),
                'interest' => $interest,
                'paid_principal' => $paid ? round($principal, 2) : 0,
                'paid_interest' => $paid ? $interest : 0,
                'paid_penalty' => 0,
                'penalty_outstanding' => 0,
                'remaining_amount' => $paid ? 0 : round($principal + $interest, 2),
                'total_outstanding' => $paid ? 0 : round($principal + $interest, 2),
                'is_overdue' => $overdueDays > 0,
                'days_past_due' => $overdueDays,
                'status' => $paid ? 'Lunas' : 'Belum Lunas',
                'paid_at' => $paid ? now()->subMonths(6)->addMonths($number)->toISOString() : null,
            ];
        })->all();
    }

    public function getCustomerLoanPayments(int $customerId, int $loanId): array
    {
        return collect(range(1, 5))->map(fn (int $number): array => [
            'id' => $number,
            'installment_number' => $number,
            'installment_numbers' => [$number],
            'type' => 'payment',
            'amount' => 1354166.66,
            'principal_amount' => 1041666.66,
            'interest_amount' => 312500.00,
            'penalty_amount' => 0,
            'advance_amount' => 0,
            'interest_receivable_amount' => 0,
            'paid_at' => now()->subMonths(6)->addMonths($number)->toDateString(),
            'reference' => 'PAY-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT),
        ])->all();
    }

    public function getCustomerLoanPayoffQuote(int $customerId, int $loanId): array
    {
        return [
            'loan_id' => $loanId,
            'as_of' => now()->toDateString(),
            'principal' => 19791666.70,
            'accrued_interest' => 0,
            'penalty' => 0,
            'total' => 19791666.70,
            'advance_balance' => 0,
        ];
    }

    public function payCustomerLoan(int $customerId, int $loanId, array $data, ?string $idempotencyKey = null): array
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);
        $installments = collect($this->getCustomerLoanInstallments($customerId, $loanId));
        $selectedIds = array_map('intval', (array) ($data['installment_ids'] ?? []));
        $selected = $installments
            ->filter(fn (array $installment): bool => $selectedIds === []
                ? $installment['id'] === (int) ($data['installment_id'] ?? 0)
                : in_array($installment['id'], $selectedIds, true))
            ->sortBy('number')
            ->values();
        $first = $selected->first();

        return [
            'id' => random_int(1000, 9999),
            'installment_number' => $first['number'] ?? null,
            'installment_numbers' => $selected->pluck('number')->all(),
            'amount' => number_format($amount, 2, '.', ''),
            'principal_amount' => number_format(round($amount * 0.76923, 2), 2, '.', ''),
            'interest_amount' => number_format(round($amount * 0.23077, 2), 2, '.', ''),
            'penalty_amount' => '0.00',
            'advance_amount' => '0.00',
            'paid_at' => now()->toISOString(),
            'reference' => 'CHN-'.strtoupper(\Illuminate\Support\Str::random(12)),
            'status' => 'Aktif',
        ];
    }

    public function payoffCustomerLoan(int $customerId, int $loanId, ?string $idempotencyKey = null): array
    {
        $quote = $this->getCustomerLoanPayoffQuote($customerId, $loanId);

        return [
            'id' => random_int(1000, 9999),
            'amount' => number_format((float) $quote['total'], 2, '.', ''),
            'principal_amount' => number_format((float) $quote['principal'], 2, '.', ''),
            'interest_amount' => number_format((float) $quote['accrued_interest'], 2, '.', ''),
            'penalty_amount' => number_format((float) $quote['penalty'], 2, '.', ''),
            'advance_amount' => '0.00',
            'paid_at' => now()->toISOString(),
            'reference' => 'CHN-PAYOFF-'.strtoupper(\Illuminate\Support\Str::random(12)),
            'status' => 'Lunas',
        ];
    }
}
