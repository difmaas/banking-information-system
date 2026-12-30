<?php

namespace Database\Seeders;

use App\Models\SystemParameter;
use App\Models\User;
use App\Modules\Banking\Models\BankAccount;
use App\Modules\Banking\Models\FundTransfer;
use App\Modules\Banking\Services\BankingService;
use App\Modules\Cis\Models\CreditHistory;
use App\Modules\Cis\Models\Customer;
use App\Modules\Cis\Models\CustomerDocument;
use App\Modules\Gls\Models\ChartOfAccount;
use App\Modules\Gls\Models\GlAccountMapping;
use App\Modules\Gls\Models\Journal;
use App\Modules\Gls\Models\JournalLine;
use App\Modules\Lns\Models\Akad;
use App\Modules\Lns\Models\Installment;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\LoanAnalysis;
use App\Modules\Lns\Models\LoanApproval;
use App\Modules\Lns\Models\LoanCollateral;
use App\Modules\Lns\Models\LoanNotification;
use App\Modules\Lns\Models\LoanProduct;
use App\Modules\Lns\Models\LoanVerification;
use App\Modules\Lns\Models\Payment;
use Illuminate\Database\Seeder;

class DomainSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedParameters();
        $this->seedChartOfAccounts();
        $this->seedBankAccountAndOpeningBalance();
        $product = $this->seedLoanProduct();
        $this->seedGlMappings($product);
        $customer = $this->seedCustomer($product);
        $this->seedWorkflowLoans($customer, $product);
    }

    private function seedParameters(): void
    {
        $parameters = [
            'approval_level_1_limit' => ['25000000', 'Batas plafon persetujuan tingkat 1.'],
            'approval_level_2_limit' => ['50000000', 'Batas plafon persetujuan tingkat 2.'],
            'approval_level_1_approvals' => ['1', 'Jumlah setuju minimal tingkat 1.'],
            'approval_level_2_approvals' => ['2', 'Jumlah setuju minimal tingkat 2.'],
            'approval_level_3_approvals' => ['2', 'Jumlah setuju minimal tingkat 3.'],
            'approval_level_3_members' => ['3', 'Jumlah anggota komite tingkat 3.'],
            'approval_level_1_members' => ['1', 'Jumlah anggota pemutus tingkat 1.'],
            'approval_level_2_members' => ['2', 'Jumlah anggota pemutus tingkat 2.'],
            'collectibility_allowed' => ['Lancar', 'Daftar kolektibilitas yang diizinkan, dipisahkan koma.'],
            'employment_allowed' => ['Karyawan Swasta,Wiraswasta,PNS,Profesional,Pedagang,Buruh,TNI/Polri', 'Daftar pekerjaan yang diizinkan, dipisahkan koma.'],
            'credit_history_allowed' => ['Lunas', 'Daftar status riwayat kredit yang diizinkan, dipisahkan koma.'],
            'installment_income_ratio_max' => ['0.3', 'Rasio angsuran maksimal terhadap penghasilan.'],
            'required_documents' => ['ktp,kk,slip_gaji', 'Dokumen wajib sebelum pengajuan kredit dikirim.'],
            'collectibility_dpd_special' => ['1', 'Batas hari tunggakan minimum kolektibilitas Dalam Perhatian Khusus.'],
            'collectibility_dpd_substandard' => ['91', 'Batas hari tunggakan minimum kolektibilitas Kurang Lancar.'],
            'collectibility_dpd_doubtful' => ['121', 'Batas hari tunggakan minimum kolektibilitas Diragukan.'],
            'collectibility_dpd_loss' => ['181', 'Batas hari tunggakan minimum kolektibilitas Macet.'],
            'scoring_weight_collectibility' => ['30', 'Bobot skor kriteria kolektibilitas.'],
            'scoring_weight_employment' => ['20', 'Bobot skor kriteria pekerjaan.'],
            'scoring_weight_income' => ['30', 'Bobot skor kriteria penghasilan.'],
            'scoring_weight_credit_history' => ['20', 'Bobot skor kriteria riwayat kredit.'],
            'scoring_min_score' => ['85', 'Skor minimum agar pengajuan direkomendasikan layak.'],
            'max_loan_to_value' => ['80', 'Batas maksimum Loan to Value (LTV) jaminan dalam persen.'],
            'reminder_days_before_due' => ['3', 'Jumlah hari sebelum jatuh tempo untuk membuat notifikasi pengingat.'],
            'ppka_rate_lancar' => ['1', 'Tarif PPKA untuk kolektibilitas Lancar dalam persen.'],
            'ppka_rate_dpk' => ['5', 'Tarif PPKA untuk kolektibilitas Dalam Perhatian Khusus dalam persen.'],
            'ppka_rate_kurang_lancar' => ['15', 'Tarif PPKA untuk kolektibilitas Kurang Lancar dalam persen.'],
            'ppka_rate_diragukan' => ['50', 'Tarif PPKA untuk kolektibilitas Diragukan dalam persen.'],
            'ppka_rate_macet' => ['100', 'Tarif PPKA untuk kolektibilitas Macet dalam persen.'],
            'bank_initial_balance' => ['1000000000', 'Saldo awal dana rekening bank operasional.'],
        ];

        foreach ($parameters as $key => [$value, $description]) {
            SystemParameter::query()->updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'description' => $description],
            );
        }
    }

    private function seedChartOfAccounts(): void
    {
        $accounts = [
            ['1000', 'Kas', 'Asset', 'Debit'],
            ['1300', 'Piutang Kredit', 'Asset', 'Debit'],
            ['1350', 'Piutang Bunga', 'Asset', 'Debit'],
            ['1360', 'Piutang Denda', 'Asset', 'Debit'],
            ['1400', 'Cadangan Kerugian Penurunan Nilai (CKPN)', 'Asset', 'Kredit'],
            ['2000', 'Kewajiban Pembayaran Dimuka', 'Liability', 'Kredit'],
            ['3000', 'Modal/Saldo Awal', 'Equity', 'Kredit'],
            ['4000', 'Pendapatan Bunga', 'Revenue', 'Kredit'],
            ['4100', 'Pendapatan Denda', 'Revenue', 'Kredit'],
            ['5000', 'Beban Penghapusan Piutang', 'Expense', 'Debit'],
            ['5100', 'Beban Penyisihan Kerugian Kredit', 'Expense', 'Debit'],
        ];

        foreach ($accounts as [$code, $name, $type, $normalBalance]) {
            ChartOfAccount::query()->firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'type' => $type, 'normal_balance' => $normalBalance],
            );
        }
    }

    private function seedBankAccountAndOpeningBalance(): void
    {
        $initial = (float) SystemParameter::value('bank_initial_balance', 1000000000);

        $bank = BankAccount::query()->firstOrCreate(
            ['account_number' => '1000000001'],
            [
                'name' => 'Rekening Operasional',
                'bank_name' => 'Bank BIS',
                'gl_account_code' => '1000',
                'is_active' => true,
            ],
        );

        $journal = Journal::query()->firstOrCreate(
            ['reference' => 'OPEN-BANK-001'],
            [
                'date' => now()->subYears(2)->toDateString(),
                'description' => 'Saldo awal rekening bank operasional',
                'source_type' => BankAccount::class,
                'source_id' => $bank->id,
            ],
        );

        foreach ([
            ['1000', $initial, 0],
            ['3000', 0, $initial],
        ] as [$code, $debit, $credit]) {
            JournalLine::query()->firstOrCreate(
                [
                    'journal_id' => $journal->id,
                    'account_id' => ChartOfAccount::query()->where('code', $code)->firstOrFail()->id,
                ],
                ['debit' => $debit, 'credit' => $credit],
            );
        }
    }

    private function seedLoanProduct(): LoanProduct
    {
        return LoanProduct::query()->firstOrCreate(
            ['code' => 'KM-01'],
            [
                'name' => 'Kredit Multiguna',
                'description' => 'Kredit konsumtif dengan bunga flat.',
                'min_amount' => 1000000,
                'max_amount' => 100000000,
                'min_tenor_months' => 6,
                'max_tenor_months' => 60,
                'interest_rate' => 1.25,
                'late_fee_daily_rate' => 0.1,
                'grace_period_days' => 0,
                'is_active' => true,
            ],
        );
    }

    private function seedGlMappings(LoanProduct $product): void
    {
        $mappings = [
            'disbursement' => ['receivable' => '1300', 'cash' => '1000'],
            'payment' => [
                'cash' => '1000',
                'receivable' => '1300',
                'interest_income' => '4000',
                'interest_receivable' => '1350',
                'penalty_receivable' => '1360',
                'advance' => '2000',
            ],
            'interest_accrual' => ['interest_receivable' => '1350', 'interest_income' => '4000'],
            'penalty_accrual' => ['penalty_receivable' => '1360', 'penalty_income' => '4100'],
            'write_off' => [
                'expense' => '5000',
                'receivable' => '1300',
                'interest_receivable' => '1350',
                'penalty_receivable' => '1360',
            ],
            'reversal' => [
                'cash' => '1000',
                'receivable' => '1300',
                'interest_income' => '4000',
                'interest_receivable' => '1350',
                'penalty_receivable' => '1360',
                'advance' => '2000',
            ],
            'provision' => ['expense' => '5100', 'allowance' => '1400'],
        ];

        foreach ($mappings as $event => $roles) {
            foreach ($roles as $role => $accountCode) {
                GlAccountMapping::query()->firstOrCreate(
                    [
                        'loan_product_id' => $product->id,
                        'event' => $event,
                        'role' => $role,
                    ],
                    ['account_code' => $accountCode],
                );
            }
        }
    }

    private function seedCustomer(LoanProduct $product): Customer
    {
        $staf = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();

        $kyc = [
            'kyc_identity_ok' => true,
            'kyc_address_ok' => true,
            'kyc_documents_ok' => true,
            'kyc_pep' => false,
            'kyc_sanctions' => false,
            'kyc_risk_level' => 'Rendah',
            'kyc_status' => 'Terverifikasi',
            'kyc_notes' => 'Sesuai dokumen identitas.',
            'kyc_verified_at' => now()->subDays(5),
            'kyc_verified_by' => $staf->id,
            'aml_checked_at' => now()->subDays(5),
            'aml_checked_by' => $analyst->id,
            'aml_notes' => 'Tidak terindikasi PEP/sanksi.',
        ];

        $customer = Customer::query()->firstOrCreate(
            ['channel_user_id' => 1],
            array_merge([
                'nik' => '3204012345678901',
                'name' => 'Nasabah Demo',
                'email' => 'nasabah@bis.test',
                'phone' => '081234567890',
                'address' => 'Jl. Contoh No. 1, Medan',
                'occupation' => 'Karyawan Swasta',
                'work_duration' => 4,
                'monthly_income' => 7500000,
                'monthly_expense' => 2750000,
                'collectibility' => 'Lancar',
            ], $kyc),
        );

        if (
            ! $customer->kyc_identity_ok
            || ! $customer->kyc_address_ok
            || ! $customer->kyc_documents_ok
            || $customer->aml_checked_at === null
            || $customer->kyc_status !== 'Terverifikasi'
        ) {
            $customer->forceFill($kyc)->save();
        }

        app(BankingService::class)->ensureCustomerAccount($customer);

        foreach ([
            ['ktp', 'ktp.jpg', 'documents/1/ktp.jpg', 245760, 'image/jpeg'],
            ['kk', 'kk.pdf', 'documents/1/kk.pdf', 512000, 'application/pdf'],
            ['slip_gaji', 'slip-gaji.pdf', 'documents/1/slip-gaji.pdf', 180000, 'application/pdf'],
        ] as [$type, $name, $path, $size, $mime]) {
            CustomerDocument::query()->firstOrCreate(
                ['customer_id' => $customer->id, 'name' => $name],
                ['type' => $type, 'path' => $path, 'size' => $size, 'mime' => $mime, 'uploaded_at' => now()->subDays(2)],
            );
        }

        foreach ([
            ['Bank Contoh', 'Kredit Multiguna', 15000000, 'Lunas', now()->subMonths(18)],
            ['Koperasi Contoh', 'Pinjaman Konsumtif', 5000000, 'Lunas', now()->subMonths(8)],
        ] as [$institution, $loanType, $amount, $status, $date]) {
            CreditHistory::query()->firstOrCreate(
                ['customer_id' => $customer->id, 'institution' => $institution, 'date' => $date->toDateString()],
                ['loan_type' => $loanType, 'amount' => $amount, 'status' => $status],
            );
        }

        $amount = 25000000;
        $tenor = 24;
        $interestRate = 1.25;
        $paidInstallments = 5;
        $amountCents = $amount * 100;
        $principalCents = intdiv($amountCents, $tenor);
        $remainderCents = $amountCents % $tenor;
        $outstanding = round(($amountCents - ($paidInstallments * $principalCents)) / 100, 2);

        $loan = Loan::query()->firstOrCreate(
            ['customer_id' => $customer->id, 'loan_product_id' => $product->id, 'amount' => $amount],
            [
                'tenor_months' => $tenor,
                'purpose' => 'Kebutuhan modal usaha',
                'interest_rate' => $interestRate,
                'status' => 'Aktif',
                'outstanding' => $outstanding,
                'disbursed_by' => $teller->id,
                'last_accrued_on' => now()->toDateString(),
                'applied_at' => now()->subMonths(7),
                'approved_at' => now()->subMonths(6),
                'disbursed_at' => now()->subMonths(6),
            ],
        );

        $interest = round($amount * $interestRate / 100, 2);

        for ($number = 1; $number <= $tenor; $number++) {
            $principal = round(($principalCents + ($number === $tenor ? $remainderCents : 0)) / 100, 2);
            $installment = Installment::query()->firstOrCreate(
                ['loan_id' => $loan->id, 'number' => $number],
                [
                    'due_date' => now()->subMonths(6)->addMonths($number)->toDateString(),
                    'amount' => $principal + $interest,
                    'principal' => $principal,
                    'interest' => $interest,
                    'paid_principal' => $number <= $paidInstallments ? $principal : 0,
                    'paid_interest' => $number <= $paidInstallments ? $interest : 0,
                    'paid_penalty' => 0,
                    'penalty_outstanding' => 0,
                    'status' => $number <= $paidInstallments ? 'Lunas' : 'Belum Lunas',
                    'paid_at' => $number <= $paidInstallments ? now()->subMonths(6)->addMonths($number) : null,
                ],
            );

            if ($number <= $paidInstallments) {
                Payment::query()->firstOrCreate(
                    ['installment_id' => $installment->id],
                    [
                        'loan_id' => $loan->id,
                        'teller_id' => $teller->id,
                        'amount' => $principal + $interest,
                        'principal_amount' => $principal,
                        'interest_amount' => $interest,
                        'penalty_amount' => 0,
                        'advance_amount' => 0,
                        'interest_receivable_amount' => 0,
                        'type' => 'payment',
                        'paid_at' => now()->subMonths(6)->addMonths($number),
                        'reference' => 'PAY-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT),
                    ],
                );
            }
        }

        Akad::query()->firstOrCreate(
            ['loan_id' => $loan->id],
            [
                'recorded_by' => $teller->id,
                'signer_name' => $customer->name,
                'signed_at' => now()->subMonths(6),
                'note' => 'Akad demo nasabah.',
            ],
        );

        $journal = Journal::query()->firstOrCreate(
            ['reference' => 'DISB-'.$loan->id],
            [
                'date' => now()->subMonths(6)->toDateString(),
                'description' => 'Pencairan kredit '.$product->name,
                'source_type' => Loan::class,
                'source_id' => $loan->id,
            ],
        );

        foreach ([
            ['1300', $loan->amount, 0],
            ['1000', 0, $loan->amount],
        ] as [$code, $debit, $credit]) {
            JournalLine::query()->firstOrCreate(
                [
                    'journal_id' => $journal->id,
                    'account_id' => ChartOfAccount::query()->where('code', $code)->firstOrFail()->id,
                ],
                ['debit' => $debit, 'credit' => $credit],
            );
        }

        $accountIds = [
            '1000' => ChartOfAccount::query()->where('code', '1000')->firstOrFail()->id,
            '1300' => ChartOfAccount::query()->where('code', '1300')->firstOrFail()->id,
            '4000' => ChartOfAccount::query()->where('code', '4000')->firstOrFail()->id,
        ];

        foreach ($loan->payments()->orderBy('id')->get() as $payment) {
            $paymentJournal = Journal::query()->firstOrCreate(
                ['reference' => 'PAY-'.$payment->id],
                [
                    'date' => $payment->paid_at->toDateString(),
                    'description' => 'Pembayaran angsuran kredit '.$loan->id,
                    'source_type' => Payment::class,
                    'source_id' => $payment->id,
                ],
            );

            $paidPrincipal = (float) ($payment->installment?->principal ?? 0);
            $paidInterest = round((float) $payment->amount - $paidPrincipal, 2);

            foreach ([
                ['1000', $payment->amount, 0],
                ['1300', 0, $paidPrincipal],
                ['4000', 0, $paidInterest],
            ] as [$code, $debit, $credit]) {
                JournalLine::query()->firstOrCreate(
                    [
                        'journal_id' => $paymentJournal->id,
                        'account_id' => $accountIds[$code],
                    ],
                    ['debit' => $debit, 'credit' => $credit],
                );
            }
        }

        foreach ([
            ['Aktif', 'Kredit dicairkan', 'Kredit #'.$loan->id.' telah dicairkan.'],
        ] as [$status, $title, $message]) {
            LoanNotification::query()->firstOrCreate(
                ['loan_id' => $loan->id, 'status' => $status, 'title' => $title],
                ['customer_id' => $customer->id, 'message' => $message, 'created_at' => now()->subMonths(6)],
            );
        }

        $this->seedCustomerBankTransfers($customer, $loan);

        return $customer;
    }

    private function seedCustomerBankTransfers(Customer $customer, Loan $loan): void
    {
        $banking = app(BankingService::class);
        $account = $banking->ensureCustomerAccount($customer);
        $bank = BankAccount::query()->where('is_active', true)->orderBy('id')->first();

        if ($bank === null || FundTransfer::query()->where('reference', 'TF-DISB-'.$loan->id)->exists()) {
            return;
        }

        $initial = (float) SystemParameter::value('bank_initial_balance', 1000000000);
        $customerBalance = 0.0;
        $bankBalance = $initial;

        $customerBalance = round($customerBalance + (float) $loan->amount, 2);
        $bankBalance = round($bankBalance - (float) $loan->amount, 2);

        FundTransfer::query()->create([
            'reference' => 'TF-DISB-'.$loan->id,
            'type' => 'disbursement',
            'direction' => 'in',
            'bank_account_id' => $bank->id,
            'customer_account_id' => $account->id,
            'loan_id' => $loan->id,
            'payment_id' => null,
            'amount' => $loan->amount,
            'bank_balance_after' => $bankBalance,
            'customer_balance_after' => $customerBalance,
            'description' => 'Pencairan kredit #'.$loan->id.' ke rekening nasabah.',
            'transferred_at' => $loan->disbursed_at ?? now(),
            'created_by' => $loan->disbursed_by,
        ]);

        foreach ($loan->payments()->orderBy('paid_at')->orderBy('id')->get() as $payment) {
            $customerBalance = round($customerBalance - (float) $payment->amount, 2);
            $bankBalance = round($bankBalance + (float) $payment->amount, 2);

            FundTransfer::query()->firstOrCreate(
                ['reference' => 'TF-PAY-'.$payment->id],
                [
                    'type' => 'payment',
                    'direction' => 'out',
                    'bank_account_id' => $bank->id,
                    'customer_account_id' => $account->id,
                    'loan_id' => $loan->id,
                    'payment_id' => $payment->id,
                    'amount' => $payment->amount,
                    'bank_balance_after' => $bankBalance,
                    'customer_balance_after' => $customerBalance,
                    'description' => 'Pembayaran kredit #'.$loan->id.' dari rekening nasabah.',
                    'transferred_at' => $payment->paid_at ?? now(),
                    'created_by' => $payment->teller_id,
                ],
            );
        }

        $account->update(['balance' => $customerBalance]);
    }

    private function seedWorkflowLoans(Customer $customer, LoanProduct $product): void
    {
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $approver = User::query()->where('email', 'komite@bis.test')->firstOrFail();

        foreach ([
            ['Diajukan', 6000000],
            ['Verifikasi', 8000000],
            ['Analisis', 12000000],
            ['Disetujui', 20000000],
        ] as [$status, $amount]) {
            $loan = Loan::query()->firstOrCreate(
                ['customer_id' => $customer->id, 'loan_product_id' => $product->id, 'amount' => $amount],
                [
                    'tenor_months' => 12,
                    'purpose' => 'Kebutuhan konsumtif',
                    'interest_rate' => 1.25,
                    'status' => $status,
                    'outstanding' => 0,
                    'applied_at' => now()->subDays(10),
                ],
            );

            if ($status === 'Diajukan') {
                continue;
            }

            LoanVerification::query()->firstOrCreate(
                ['loan_id' => $loan->id],
                ['officer_id' => $officer->id, 'decision' => 'Diteruskan', 'reason' => null],
            );

            if ($status === 'Verifikasi') {
                continue;
            }

            $collateralValue = round($amount / 0.8, 2);

            $analysis = LoanAnalysis::query()->firstOrCreate(
                ['loan_id' => $loan->id],
                [
                    'analyst_id' => $analyst->id,
                    'collectibility_ok' => true,
                    'employment_ok' => true,
                    'income_ok' => true,
                    'credit_history_ok' => true,
                    'credit_score' => 100,
                    'score_grade' => 'A',
                    'scoring_detail' => [
                        'collectibility' => ['weight' => 30, 'achieved' => 30],
                        'employment' => ['weight' => 20, 'achieved' => 20],
                        'income' => ['weight' => 30, 'achieved' => 30],
                        'credit_history' => ['weight' => 20, 'achieved' => 20],
                    ],
                    'collateral_value' => $collateralValue,
                    'ltv_ratio' => 80,
                    'collateral_ok' => true,
                    'survey_result' => 'Survei demo selesai.',
                    'collateral' => 'Deposito',
                    'recommendation' => 'Layak',
                ],
            );

            LoanCollateral::query()->firstOrCreate(
                ['loan_id' => $loan->id, 'type' => 'Deposito', 'description' => 'Deposito berjangka'],
                [
                    'loan_analysis_id' => $analysis->id,
                    'owner_name' => $customer->name,
                    'document_number' => 'DEP-'.str_pad((string) $loan->id, 5, '0', STR_PAD_LEFT),
                    'market_value' => $collateralValue,
                    'appraisal_value' => $collateralValue,
                    'appraised_by' => 'Penilai Internal',
                    'appraised_at' => now()->subDays(3),
                ],
            );

            foreach ([
                'Diajukan' => ['Pengajuan diterima', 'Pengajuan kredit #'.$loan->id.' telah diterima.'],
                'Verifikasi' => ['Verifikasi selesai', 'Pengajuan kredit #'.$loan->id.' diteruskan ke analis.'],
                'Analisis' => ['Analisis selesai', 'Pengajuan kredit #'.$loan->id.' telah dianalisis: Layak.'],
                'Disetujui' => ['Pengajuan disetujui', 'Pengajuan kredit #'.$loan->id.' telah disetujui.'],
            ] as $stageStatus => [$title, $message]) {
                $stageOrder = ['Diajukan' => 0, 'Verifikasi' => 1, 'Analisis' => 2, 'Disetujui' => 3];
                if ($stageOrder[$stageStatus] > $stageOrder[$status]) {
                    continue;
                }

                LoanNotification::query()->firstOrCreate(
                    ['loan_id' => $loan->id, 'status' => $stageStatus, 'title' => $title],
                    ['customer_id' => $customer->id, 'message' => $message, 'created_at' => now()->subDays(10 - $stageOrder[$stageStatus])],
                );
            }

            if ($status === 'Analisis') {
                continue;
            }

            LoanApproval::query()->firstOrCreate(
                ['loan_id' => $loan->id, 'approver_id' => $approver->id],
                ['level' => 1, 'decision' => 'Setuju'],
            );

            $loan->update(['approved_at' => now()->subDays(2)]);
        }
    }
}
