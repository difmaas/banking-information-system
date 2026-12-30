<?php

namespace App\Modules\Lns\Services;

use App\Models\SystemParameter;
use App\Models\User;
use App\Modules\Banking\Services\BankingService;
use App\Modules\Cis\Services\CisService;
use App\Modules\Gls\Services\GlsService;
use App\Modules\Lns\Models\Akad;
use App\Modules\Lns\Models\Installment;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\LoanAnalysis;
use App\Modules\Lns\Models\LoanApproval;
use App\Modules\Lns\Models\LoanNotification;
use App\Modules\Lns\Models\LoanProduct;
use App\Modules\Lns\Models\LoanRestructure;
use App\Modules\Lns\Models\LoanRestructureRequest;
use App\Modules\Lns\Models\LoanWriteOff;
use App\Modules\Lns\Models\LoanWriteOffRequest;
use App\Modules\Lns\Models\Payment;
use App\Services\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class LnsService
{
    private const STATUS_DIAJUKAN = 'Diajukan';

    private const STATUS_VERIFIKASI = 'Verifikasi';

    private const STATUS_ANALISIS = 'Analisis';

    private const STATUS_DISETUJUI = 'Disetujui';

    private const STATUS_DITOLAK = 'Ditolak';

    private const STATUS_AKTIF = 'Aktif';

    private const STATUS_LUNAS = 'Lunas';

    private const STATUS_DIHAPUSKAN = 'Dihapuskan';

    private const STATUS_BELUM_LUNAS = 'Belum Lunas';

    private const REQUEST_STATUS_PENDING = 'Menunggu';

    private const REQUEST_STATUS_APPROVED = 'Disetujui';

    private const REQUEST_STATUS_REJECTED = 'Ditolak';

    private const DECISION_DITERUSKAN = 'Diteruskan';

    private const DECISION_TOLAK = 'Tolak';

    private const DECISION_SETUJU = 'Setuju';

    private const MINIMUM_PAYMENT = 100000.0;

    public function __construct(
        private readonly CisService $cis,
        private readonly GlsService $gls,
        private readonly AuditLogger $audit,
        private readonly LnsProvisionService $provisions,
        private readonly BankingService $banking,
        private readonly LnsServicingService $servicing,
    ) {}

    /**
     * @return array<int, array<string, mixed>>
     */
    public function products(): array
    {
        return LoanProduct::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (LoanProduct $product): array => [
                'id' => $product->id,
                'code' => $product->code,
                'name' => $product->name,
                'description' => $product->description,
                'min_amount' => $product->min_amount,
                'max_amount' => $product->max_amount,
                'min_tenor_months' => $product->min_tenor_months,
                'max_tenor_months' => $product->max_tenor_months,
                'interest_rate' => $product->interest_rate,
            ])
            ->all();
    }

    public function monthlyInstallment(float $amount, int $tenorMonths, float $interestRate): float
    {
        if ($tenorMonths <= 0) {
            throw new RuntimeException('Tenor must be greater than zero.');
        }

        $total = $amount + ($amount * $interestRate / 100 * $tenorMonths);

        return round($total / $tenorMonths, 2);
    }

    /**
     * @return array<int, string>
     */
    public function requiredDocuments(): array
    {
        $value = SystemParameter::value('required_documents', 'ktp,kk,slip_gaji');

        return array_values(array_filter(
            array_map('trim', explode(',', (string) $value)),
        ));
    }

    /**
     * Accumulates the rounded installment in integer cents so the reported
     * total matches the exact amount collected across all installments.
     *
     * @return array<string, mixed>
     */
    public function simulateInstallment(int $productId, float $amount, int $tenorMonths): array
    {
        $product = LoanProduct::query()->findOrFail($productId);

        if ($amount < (float) $product->min_amount || $amount > (float) $product->max_amount) {
            throw new RuntimeException('Amount is outside the product limit.');
        }

        if ($tenorMonths < $product->min_tenor_months || $tenorMonths > $product->max_tenor_months) {
            throw new RuntimeException('Tenor is outside the product limit.');
        }

        $monthly = $this->monthlyInstallment($amount, $tenorMonths, (float) $product->interest_rate);
        $total = round((int) round($monthly * 100) * $tenorMonths / 100, 2);

        return [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'amount' => $amount,
            'tenor_months' => $tenorMonths,
            'interest_rate' => $product->interest_rate,
            'monthly_installment' => $monthly,
            'total_interest' => round($total - $amount, 2),
            'total_payment' => $total,
        ];
    }

    public function assertDocumentsComplete(int $channelUserId): void
    {
        $uploaded = collect($this->cis->documents($channelUserId))
            ->pluck('type')
            ->all();
        $missing = array_values(array_diff($this->requiredDocuments(), $uploaded));

        if ($missing !== []) {
            throw new RuntimeException('Dokumen wajib belum lengkap: '.implode(', ', $missing));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function createLoan(int $channelUserId, array $data): array
    {
        $customer = $this->cis->findByChannelUserId($channelUserId);
        $product = LoanProduct::query()->findOrFail((int) $data['product_id']);

        $amount = (float) $data['amount'];
        $tenor = (int) $data['tenor_months'];

        if ($amount < (float) $product->min_amount || $amount > (float) $product->max_amount) {
            throw new RuntimeException('Amount is outside the product limit.');
        }

        if ($tenor < $product->min_tenor_months || $tenor > $product->max_tenor_months) {
            throw new RuntimeException('Tenor is outside the product limit.');
        }

        $this->assertDocumentsComplete($channelUserId);
        $this->cis->assertEligibleForCredit($channelUserId);

        $loan = DB::transaction(fn (): Loan => $customer->loans()->create([
            'loan_product_id' => $product->id,
            'amount' => $amount,
            'tenor_months' => $tenor,
            'purpose' => $data['purpose'] ?? null,
            'interest_rate' => $product->interest_rate,
            'status' => self::STATUS_DIAJUKAN,
            'outstanding' => 0,
            'applied_at' => now(),
        ]));

        $this->audit->log('loan.created', Loan::class, $loan->id, [
            'product_id' => $product->id,
            'amount' => $loan->amount,
            'tenor_months' => $loan->tenor_months,
            'purpose' => $loan->purpose,
        ]);

        return $this->loanArray($loan->load('product'));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function loans(int $channelUserId): array
    {
        return Loan::query()
            ->whereHas('customer', fn ($query) => $query->where('channel_user_id', $channelUserId))
            ->with('product')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Loan $loan): array => $this->loanArray($loan))
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function loan(int $channelUserId, int $loanId): array
    {
        $loan = $this->loanForCustomer($channelUserId, $loanId)
            ->load(['product', 'verifications', 'analyses', 'approvals', 'akad']);

        return array_merge($this->loanArray($loan), [
            'timeline' => $this->timeline($loan),
            'rejection_reason' => $this->rejectionReason($loan),
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function installments(int $channelUserId, int $loanId): array
    {
        $loan = $this->loanForCustomer($channelUserId, $loanId);

        return $loan->installments()
            ->orderBy('number')
            ->get()
            ->map(function (Installment $installment): array {
                $payable = in_array($installment->status, [self::STATUS_BELUM_LUNAS, 'Sebagian'], true);
                $dueDate = $installment->due_date->copy()->startOfDay();
                $overdueDays = $payable && $dueDate->lt(today())
                    ? (int) $dueDate->diffInDays(today())
                    : 0;

                return [
                    'id' => $installment->id,
                    'number' => $installment->number,
                    'due_date' => $installment->due_date->toDateString(),
                    'amount' => $installment->amount,
                    'principal' => $installment->principal,
                    'interest' => $installment->interest,
                    'paid_principal' => $installment->paid_principal,
                    'paid_interest' => $installment->paid_interest,
                    'paid_penalty' => $installment->paid_penalty,
                    'penalty_outstanding' => $installment->penalty_outstanding,
                    'remaining_amount' => $installment->remainingAmount(),
                    'total_outstanding' => $installment->totalOutstanding(),
                    'is_overdue' => $overdueDays > 0,
                    'days_past_due' => $overdueDays,
                    'status' => $installment->status,
                    'paid_at' => $installment->paid_at?->toISOString(),
                ];
            })
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function notifications(int $channelUserId): array
    {
        $customer = $this->cis->findByChannelUserId($channelUserId);

        return $customer->notifications()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (LoanNotification $notification): array => [
                'id' => $notification->id,
                'loan_id' => $notification->loan_id,
                'status' => $notification->status,
                'title' => $notification->title,
                'message' => $notification->message,
                'read_at' => $notification->read_at?->toISOString(),
                'created_at' => $notification->created_at?->toISOString(),
            ])
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function payments(int $channelUserId, int $loanId): array
    {
        $loan = $this->loanForCustomer($channelUserId, $loanId);

        return $loan->payments()
            ->with(['installment', 'allocations.installment', 'reversal'])
            ->orderByDesc('paid_at')
            ->get()
            ->map(fn (Payment $payment): array => [
                'id' => $payment->id,
                'installment_number' => $payment->installment?->number,
                'installment_numbers' => $payment->installmentNumbers(),
                'amount' => $payment->amount,
                'principal_amount' => $payment->principal_amount,
                'interest_amount' => $payment->interest_amount,
                'penalty_amount' => $payment->penalty_amount,
                'advance_amount' => $payment->advance_amount,
                'type' => $payment->type,
                'reversed' => $payment->reversal !== null,
                'paid_at' => $payment->paid_at->toISOString(),
                'reference' => $payment->reference,
            ])
            ->all();
    }

    public function verify(int $loanId, int $officerId, string $decision, ?string $reason): void
    {
        $this->assertActorCan($officerId, 'lns.verify');

        if (! in_array($decision, [self::DECISION_DITERUSKAN, self::DECISION_TOLAK], true)) {
            throw new RuntimeException('Keputusan verifikasi tidak valid.');
        }

        if ($decision === self::DECISION_TOLAK && ! filled($reason)) {
            throw new RuntimeException('Alasan wajib diisi apabila pengajuan ditolak.');
        }

        DB::transaction(function () use ($loanId, $officerId, $decision, $reason): void {
            $loan = Loan::query()->whereKey($loanId)->lockForUpdate()->firstOrFail();

            if ($loan->status !== self::STATUS_DIAJUKAN) {
                throw new RuntimeException('Verifikasi hanya dapat dilakukan untuk pengajuan yang diajukan.');
            }

            $loan->verifications()->create([
                'officer_id' => $officerId,
                'decision' => $decision,
                'reason' => $reason,
            ]);

            $loan->update([
                'status' => $decision === self::DECISION_DITERUSKAN ? self::STATUS_VERIFIKASI : self::STATUS_DITOLAK,
            ]);
        });

        $this->audit->log('loan.verified', Loan::class, $loanId, [
            'decision' => $decision,
            'reason' => $reason,
        ], $officerId);
    }

    /**
     * Compute the four feasibility criteria without persisting an analysis.
     *
     * @return array<string, mixed>
     */
    public function analysisCriteria(int $loanId): array
    {
        $loan = Loan::query()->with(['customer.creditHistories'])->findOrFail($loanId);
        $customer = $loan->customer;
        $monthly = $this->monthlyInstallment(
            (float) $loan->amount,
            $loan->tenor_months,
            (float) $loan->interest_rate,
        );
        $maxRatio = (float) SystemParameter::value('installment_income_ratio_max', 0.3);
        $income = (float) ($customer->monthly_income ?? 0);
        $collectibilityAllowed = array_map('trim', explode(',', (string) SystemParameter::value('collectibility_allowed', 'Lancar')));
        $employmentAllowed = array_map(
            fn (string $occupation): string => Str::lower(trim($occupation)),
            explode(',', (string) SystemParameter::value('employment_allowed', 'Karyawan Swasta,Wiraswasta,PNS,Profesional,Pedagang,Buruh,TNI/Polri')),
        );
        $creditHistoryAllowed = array_map('trim', explode(',', (string) SystemParameter::value('credit_history_allowed', 'Lunas')));

        $criteria = [
            'collectibility_ok' => in_array((string) $customer->collectibility, $collectibilityAllowed, true),
            'employment_ok' => filled($customer->occupation)
                && in_array(Str::lower(trim((string) $customer->occupation)), $employmentAllowed, true),
            'income_ok' => $income > 0 && $monthly <= $income * $maxRatio,
            'credit_history_ok' => $customer->creditHistories->isNotEmpty()
                && $customer->creditHistories->every(fn ($history): bool => in_array((string) $history->status, $creditHistoryAllowed, true)),
        ];

        $scoring = $this->scoring($criteria);
        $minScore = (int) SystemParameter::value('scoring_min_score', 85);

        return [
            'loan' => $loan,
            'monthly_installment' => $monthly,
            ...$criteria,
            ...$scoring,
            'min_score' => $minScore,
            'recommendation' => collect($criteria)->every(fn (bool $ok): bool => $ok)
                && $scoring['credit_score'] >= $minScore ? 'Layak' : 'Tidak Layak',
        ];
    }

    /**
     * @param  array<string, mixed>  $survey
     * @return array<string, mixed>
     */
    public function analyze(int $loanId, int $analystId, array $survey): array
    {
        $this->assertActorCan($analystId, 'lns.analyze');

        if (! filled($survey['survey_result'] ?? null)) {
            throw new RuntimeException('Survei wajib diisi sebelum mengirim rekomendasi.');
        }

        $criteria = $this->analysisCriteria($loanId);
        $loan = $criteria['loan'];
        $monthly = $criteria['monthly_installment'];
        $collectibilityOk = $criteria['collectibility_ok'];
        $employmentOk = $criteria['employment_ok'];
        $incomeOk = $criteria['income_ok'];
        $creditHistoryOk = $criteria['credit_history_ok'];
        $scoring = [
            'credit_score' => $criteria['credit_score'],
            'score_grade' => $criteria['score_grade'],
            'scoring_detail' => $criteria['scoring_detail'],
        ];
        $collateral = $this->evaluateCollateral((float) $loan->amount, $survey);
        $minScore = (int) SystemParameter::value('scoring_min_score', 85);
        $recommendation = collect([
            $collectibilityOk,
            $employmentOk,
            $incomeOk,
            $creditHistoryOk,
            $collateral['collateral_ok'],
        ])->every(fn (bool $ok): bool => $ok)
            && $scoring['credit_score'] >= $minScore ? 'Layak' : 'Tidak Layak';

        $analysis = DB::transaction(function () use ($loanId, $analystId, $survey, $collectibilityOk, $employmentOk, $incomeOk, $creditHistoryOk, $recommendation, $scoring, $collateral): LoanAnalysis {
            $loan = Loan::query()->whereKey($loanId)->with('customer')->lockForUpdate()->firstOrFail();

            if ($loan->status !== self::STATUS_VERIFIKASI) {
                throw new RuntimeException('Analisis hanya dapat dilakukan untuk pengajuan yang terverifikasi.');
            }

            $analysis = $loan->analyses()->create([
                'analyst_id' => $analystId,
                'collectibility_ok' => $collectibilityOk,
                'employment_ok' => $employmentOk,
                'income_ok' => $incomeOk,
                'credit_history_ok' => $creditHistoryOk,
                'survey_result' => $survey['survey_result'] ?? null,
                'collateral' => $survey['collateral'] ?? null,
                'credit_score' => $scoring['credit_score'],
                'score_grade' => $scoring['score_grade'],
                'scoring_detail' => $scoring['scoring_detail'],
                'collateral_value' => $collateral['collateral_value'],
                'ltv_ratio' => $collateral['ltv_ratio'],
                'collateral_ok' => $collateral['collateral_ok'],
                'recommendation' => $recommendation,
            ]);

            if ($collateral['collateral_value'] !== null) {
                $loan->collaterals()->create([
                    'loan_analysis_id' => $analysis->id,
                    'type' => (string) ($survey['collateral_type'] ?? $survey['collateral'] ?? 'Jaminan'),
                    'description' => (string) ($survey['collateral'] ?? 'Jaminan kredit'),
                    'owner_name' => $loan->customer?->name,
                    'market_value' => $collateral['collateral_value'],
                    'appraisal_value' => $collateral['collateral_value'],
                    'notes' => $survey['collateral_notes'] ?? null,
                ]);
            }

            $loan->update(['status' => self::STATUS_ANALISIS]);

            return $analysis;
        });

        $this->audit->log('loan.analyzed', Loan::class, $loan->id, [
            'recommendation' => $recommendation,
            'collectibility_ok' => $collectibilityOk,
            'employment_ok' => $employmentOk,
            'income_ok' => $incomeOk,
            'credit_history_ok' => $creditHistoryOk,
            'credit_score' => $scoring['credit_score'],
            'score_grade' => $scoring['score_grade'],
            'ltv_ratio' => $collateral['ltv_ratio'],
            'collateral_ok' => $collateral['collateral_ok'],
        ], $analystId);

        return [
            'id' => $analysis->id,
            'collectibility_ok' => $analysis->collectibility_ok,
            'employment_ok' => $analysis->employment_ok,
            'income_ok' => $analysis->income_ok,
            'credit_history_ok' => $analysis->credit_history_ok,
            'credit_score' => $analysis->credit_score,
            'score_grade' => $analysis->score_grade,
            'scoring_detail' => $analysis->scoring_detail,
            'collateral_value' => $analysis->collateral_value,
            'ltv_ratio' => $analysis->ltv_ratio,
            'collateral_ok' => $analysis->collateral_ok,
            'monthly_installment' => $monthly,
            'recommendation' => $analysis->recommendation,
        ];
    }

    /**
     * @param  array<string, bool>  $criteria
     * @return array{credit_score: int, score_grade: string, scoring_detail: array<string, array{weight: int, achieved: int}>}
     */
    private function scoring(array $criteria): array
    {
        $weights = [
            'collectibility' => (int) SystemParameter::value('scoring_weight_collectibility', 30),
            'employment' => (int) SystemParameter::value('scoring_weight_employment', 20),
            'income' => (int) SystemParameter::value('scoring_weight_income', 30),
            'credit_history' => (int) SystemParameter::value('scoring_weight_credit_history', 20),
        ];

        $detail = [];
        $score = 0;

        foreach ($weights as $key => $weight) {
            $achieved = ($criteria[$key.'_ok'] ?? false) ? $weight : 0;
            $detail[$key] = ['weight' => $weight, 'achieved' => $achieved];
            $score += $achieved;
        }

        return [
            'credit_score' => $score,
            'score_grade' => match (true) {
                $score >= 90 => 'A',
                $score >= 80 => 'B',
                $score >= 70 => 'C',
                $score >= 60 => 'D',
                default => 'E',
            },
            'scoring_detail' => $detail,
        ];
    }

    /**
     * @param  array<string, mixed>  $survey
     * @return array{collateral_value: float|null, ltv_ratio: float|null, collateral_ok: bool}
     */
    private function evaluateCollateral(float $amount, array $survey): array
    {
        $raw = $survey['collateral_value'] ?? null;

        if ($raw === null || $raw === '') {
            return ['collateral_value' => null, 'ltv_ratio' => null, 'collateral_ok' => true];
        }

        $value = round((float) $raw, 2);

        if ($value <= 0) {
            return ['collateral_value' => $value, 'ltv_ratio' => null, 'collateral_ok' => false];
        }

        $maxLtv = (float) SystemParameter::value('max_loan_to_value', 80);
        $ltv = round($amount / $value * 100, 2);

        return [
            'collateral_value' => $value,
            'ltv_ratio' => $ltv,
            'collateral_ok' => $ltv <= $maxLtv,
        ];
    }

    /**
     * @return array{level: int, required: int, members: int}
     */
    public function approvalLevel(float $amount): array
    {
        $limit1 = (float) SystemParameter::value('approval_level_1_limit', 25000000);
        $limit2 = (float) SystemParameter::value('approval_level_2_limit', 50000000);

        if ($amount <= $limit1) {
            return $this->approvalRequirements(1);
        }

        if ($amount <= $limit2) {
            return $this->approvalRequirements(2);
        }

        return $this->approvalRequirements(3);
    }

    /**
     * @return array<string, mixed>
     */
    public function approve(int $loanId, int $approverId, string $decision): array
    {
        $this->assertActorCan($approverId, 'lns.approve');

        if (! in_array($decision, [self::DECISION_SETUJU, self::DECISION_TOLAK], true)) {
            throw new RuntimeException('Keputusan persetujuan tidak valid.');
        }

        $loan = Loan::query()->findOrFail($loanId);

        if ($loan->analyses()->where('analyst_id', $approverId)->exists()) {
            throw new RuntimeException('Analis tidak boleh menjadi pemutus pengajuan yang dianalisisnya sendiri.');
        }

        $firstApproval = $loan->approvals()->oldest('id')->first();
        $level = $firstApproval === null
            ? $this->approvalLevel((float) $loan->amount)
            : $this->approvalRequirements((int) $firstApproval->level);

        $approval = DB::transaction(function () use ($loanId, $approverId, $decision, $level): LoanApproval {
            $loan = Loan::query()->whereKey($loanId)->lockForUpdate()->firstOrFail();

            if ($loan->status !== self::STATUS_ANALISIS) {
                throw new RuntimeException('Persetujuan hanya dapat dilakukan untuk pengajuan dalam tahap analisis.');
            }

            if ($loan->approvals()->count() >= $level['members']) {
                throw new RuntimeException('Jumlah pemutus untuk tingkat ini sudah mencukupi.');
            }

            if ($loan->approvals()->where('approver_id', $approverId)->exists()) {
                throw new RuntimeException('Pemutus sudah memberikan keputusan untuk pengajuan ini.');
            }

            $approval = $loan->approvals()->create([
                'approver_id' => $approverId,
                'level' => $level['level'],
                'decision' => $decision,
            ]);

            $approved = $loan->approvals()
                ->where('level', $level['level'])
                ->where('decision', self::DECISION_SETUJU)
                ->count();
            $rejected = $loan->approvals()
                ->where('level', $level['level'])
                ->where('decision', self::DECISION_TOLAK)
                ->count();

            if ($approved >= $level['required']) {
                $loan->update([
                    'status' => self::STATUS_DISETUJUI,
                    'approved_at' => now(),
                ]);
            } elseif ($rejected > $level['members'] - $level['required']) {
                $loan->update(['status' => self::STATUS_DITOLAK]);
            }

            return $approval;
        });

        $this->audit->log('loan.approved', Loan::class, $loanId, [
            'decision' => $decision,
            'level' => $approval->level,
            'status' => $loan->fresh()->status,
        ], $approverId);

        return [
            'id' => $approval->id,
            'level' => $approval->level,
            'decision' => $approval->decision,
            'status' => $loan->fresh()->status,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function recordAkad(int $loanId, array $data, int $tellerId): array
    {
        $this->assertActorCan($tellerId, 'lns.disburse');

        $akad = DB::transaction(function () use ($loanId, $data, $tellerId): Akad {
            $loan = Loan::query()->whereKey($loanId)->lockForUpdate()->firstOrFail();

            if ($loan->status !== self::STATUS_DISETUJUI) {
                throw new RuntimeException('Akad hanya dapat dicatat untuk pengajuan yang disetujui.');
            }

            return $loan->akad()->updateOrCreate(
                ['loan_id' => $loan->id],
                [
                    'recorded_by' => $tellerId,
                    'signer_name' => (string) $data['signer_name'],
                    'signed_at' => isset($data['signed_at']) ? Carbon::parse($data['signed_at']) : now(),
                    'signature_data' => $data['signature_data'] ?? null,
                    'note' => $data['note'] ?? null,
                ],
            );
        });

        $this->audit->log('loan.akad_recorded', Loan::class, $loanId, [
            'akad_id' => $akad->id,
            'signer_name' => $akad->signer_name,
            'signed_at' => $akad->signed_at->toISOString(),
        ], $tellerId);

        return [
            'id' => $akad->id,
            'loan_id' => $loanId,
            'signer_name' => $akad->signer_name,
            'signed_at' => $akad->signed_at->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function disburse(int $loanId, int $tellerId): array
    {
        $this->assertActorCan($tellerId, 'lns.disburse');

        DB::transaction(function () use ($loanId, $tellerId): void {
            $loan = Loan::query()->whereKey($loanId)->with(['product', 'akad'])->lockForUpdate()->firstOrFail();

            if ($loan->status !== self::STATUS_DISETUJUI) {
                throw new RuntimeException('Only approved loans can be disbursed.');
            }

            if ($loan->akad === null) {
                throw new RuntimeException('Akad belum dicatat. Catat akad terlebih dahulu sebelum pencairan.');
            }

            if ((int) $loan->akad->recorded_by === $tellerId) {
                throw new RuntimeException('Pencatatan akad dan pencairan harus dilakukan oleh aktor yang berbeda.');
            }

            $bank = $this->banking->lockBankAccount();
            $this->banking->assertBankSufficient($bank, (float) $loan->amount);

            $loan->update([
                'status' => self::STATUS_AKTIF,
                'disbursed_by' => $tellerId,
                'outstanding' => $loan->amount,
                'accrued_interest' => 0,
                'penalty_outstanding' => 0,
                'advance_balance' => 0,
                'days_past_due' => 0,
                'collectibility' => 'Lancar',
                'last_accrued_on' => now()->toDateString(),
                'disbursed_at' => now(),
            ]);

            $this->generateInstallments($loan);
            $this->gls->recordDisbursement($loan);
            $this->banking->recordDisbursement($loan, $bank, $tellerId);
        });

        $loan = Loan::query()->findOrFail($loanId);

        $this->audit->log('loan.disbursed', Loan::class, $loanId, [
            'amount' => $loan->amount,
        ], $tellerId);

        return $this->loanArray($loan->load('product'));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function recordPayment(int $loanId, array $data, int $tellerId): array
    {
        $this->assertActorCan($tellerId, 'lns.payment');

        return $this->applyPayment($loanId, $data, $tellerId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function recordChannelPayment(int $channelUserId, int $loanId, array $data): array
    {
        $loan = $this->loanForCustomer($channelUserId, $loanId);
        $data['reference'] = 'CHN-'.strtoupper(Str::random(12));

        return $this->applyPayment($loan->id, $data, null, ['channel_user_id' => $channelUserId]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $auditMeta
     * @return array<string, mixed>
     */
    private function applyPayment(int $loanId, array $data, ?int $tellerId, array $auditMeta = []): array
    {
        $result = DB::transaction(function () use ($loanId, $data, $tellerId): array {
            $loan = Loan::query()->whereKey($loanId)->with('product')->lockForUpdate()->firstOrFail();

            if ($loan->status !== self::STATUS_AKTIF) {
                throw new RuntimeException('Only active loans can receive payments.');
            }

            $amount = round((float) ($data['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw new RuntimeException('Nominal pembayaran harus lebih dari nol.');
            }

            $installmentIds = collect($data['installment_ids'] ?? [])
                ->map(fn (mixed $id): int => (int) $id)
                ->unique()
                ->values()
                ->all();
            $targetInstallmentId = isset($data['installment_id']) ? (int) $data['installment_id'] : null;
            $allInstallments = $loan->installments()->orderBy('number')->get();
            $payableStatuses = [self::STATUS_BELUM_LUNAS, 'Sebagian'];
            $payableInstallments = $allInstallments
                ->filter(fn (Installment $installment): bool => in_array($installment->status, $payableStatuses, true))
                ->values();

            if ($installmentIds !== []) {
                $selected = collect();

                foreach ($installmentIds as $installmentId) {
                    $installment = $allInstallments->firstWhere('id', $installmentId);

                    if ($installment === null) {
                        throw new RuntimeException('Angsuran tidak ditemukan pada pinjaman ini.');
                    }

                    if (! in_array($installment->status, $payableStatuses, true)) {
                        throw new RuntimeException('Angsuran sudah lunas atau tidak aktif.');
                    }

                    $selected->push($installment);
                }

                $selected = $selected->sortBy('number')->values();
                $selectedIds = $selected->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
                $expectedIds = $payableInstallments
                    ->take($selected->count())
                    ->pluck('id')
                    ->map(fn (mixed $id): int => (int) $id)
                    ->all();

                if ($selectedIds !== $expectedIds) {
                    throw new RuntimeException('Pembayaran harus dimulai dari angsuran tertua dan berurutan.');
                }

                $queue = $selected;
            } elseif ($targetInstallmentId !== null) {
                $target = $allInstallments->firstWhere('id', $targetInstallmentId);

                if ($target === null) {
                    throw new RuntimeException('Angsuran tidak ditemukan pada pinjaman ini.');
                }

                if (! in_array($target->status, $payableStatuses, true)) {
                    throw new RuntimeException('Angsuran sudah lunas atau tidak aktif.');
                }

                if ((int) $payableInstallments->first()?->id !== (int) $target->id) {
                    throw new RuntimeException('Pembayaran harus dimulai dari angsuran tertua dan berurutan.');
                }

                $queue = $payableInstallments
                    ->filter(fn (Installment $installment): bool => $installment->number >= $target->number)
                    ->values();
            } else {
                $queue = $payableInstallments;
            }

            $targetTotal = round($queue->sum(fn (Installment $installment): float => $installment->totalOutstanding()), 2);
            $isFullSettlementBelowMinimum = $targetTotal > 0
                && $targetTotal < self::MINIMUM_PAYMENT
                && $amount + 0.001 >= $targetTotal;

            if ($amount + 0.001 < self::MINIMUM_PAYMENT && ! $isFullSettlementBelowMinimum) {
                throw new RuntimeException('Minimal pembayaran angsuran adalah Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000.');
            }

            $reference = (string) ($data['reference'] ?? 'PAY-'.strtoupper(Str::random(10)));

            if (Payment::query()->where('reference', $reference)->exists()) {
                throw new RuntimeException('Referensi pembayaran sudah digunakan.');
            }

            $bank = $this->banking->lockBankAccount();
            $account = $this->banking->lockCustomerAccount($loan->customer);
            $this->banking->assertCustomerSufficient($account, $amount);

            $cash = $amount;
            $allocations = [];
            $principalTotal = 0.0;
            $interestTotal = 0.0;
            $penaltyTotal = 0.0;
            $advanceTotal = 0.0;
            $interestReceivableTotal = 0.0;
            $remainingAccrued = round((float) $loan->accrued_interest, 2);
            $penaltyOutstanding = round((float) $loan->penalty_outstanding, 2);
            $outstanding = round((float) $loan->outstanding, 2);
            $advanceBalance = round((float) $loan->advance_balance, 2);
            $firstInstallmentId = null;

            foreach ($queue as $installment) {
                if ($cash <= 0.001) {
                    break;
                }

                foreach ($installment->penalties()->where('status', 'Outstanding')->orderBy('date')->orderBy('id')->get() as $penalty) {
                    if ($cash <= 0.001) {
                        break;
                    }

                    $outstandingPenalty = $penalty->outstandingAmount();

                    if ($outstandingPenalty <= 0.001) {
                        continue;
                    }

                    $pay = round(min($cash, $outstandingPenalty), 2);
                    $cash = round($cash - $pay, 2);
                    $newPaid = round((float) $penalty->paid_amount + $pay, 2);
                    $fullyPaid = $newPaid >= (float) $penalty->amount - 0.001;

                    $penalty->update([
                        'paid_amount' => $newPaid,
                        'status' => $fullyPaid ? 'Paid' : 'Outstanding',
                        'paid_at' => $fullyPaid ? now() : null,
                    ]);

                    $installment->paid_penalty = round((float) $installment->paid_penalty + $pay, 2);
                    $installment->penalty_outstanding = round(max(0, (float) $installment->penalty_outstanding - $pay), 2);
                    $penaltyOutstanding = round(max(0, $penaltyOutstanding - $pay), 2);
                    $penaltyTotal = round($penaltyTotal + $pay, 2);
                    $allocations[] = [
                        'installment_id' => $installment->id,
                        'loan_penalty_id' => $penalty->id,
                        'component' => 'penalty',
                        'amount' => $pay,
                    ];
                    $firstInstallmentId ??= $installment->id;
                }

                if ($cash > 0.001) {
                    $remainingInterest = $installment->remainingInterest();

                    if ($remainingInterest > 0.001) {
                        $pay = round(min($cash, $remainingInterest), 2);
                        $cash = round($cash - $pay, 2);
                        $installment->paid_interest = round((float) $installment->paid_interest + $pay, 2);
                        $fromReceivable = round(min($remainingAccrued, $pay), 2);
                        $remainingAccrued = round($remainingAccrued - $fromReceivable, 2);
                        $interestReceivableTotal = round($interestReceivableTotal + $fromReceivable, 2);
                        $interestTotal = round($interestTotal + $pay, 2);
                        $allocations[] = [
                            'installment_id' => $installment->id,
                            'loan_penalty_id' => null,
                            'component' => 'interest',
                            'amount' => $pay,
                        ];
                        $firstInstallmentId ??= $installment->id;
                    }
                }

                if ($cash > 0.001) {
                    $remainingPrincipal = $installment->remainingPrincipal();

                    if ($remainingPrincipal > 0.001) {
                        $pay = round(min($cash, $remainingPrincipal), 2);
                        $cash = round($cash - $pay, 2);
                        $installment->paid_principal = round((float) $installment->paid_principal + $pay, 2);
                        $outstanding = round(max(0, $outstanding - $pay), 2);
                        $principalTotal = round($principalTotal + $pay, 2);
                        $allocations[] = [
                            'installment_id' => $installment->id,
                            'loan_penalty_id' => null,
                            'component' => 'principal',
                            'amount' => $pay,
                        ];
                        $firstInstallmentId ??= $installment->id;
                    }
                }

                $paidAny = (float) $installment->paid_principal > 0.001
                    || (float) $installment->paid_interest > 0.001
                    || (float) $installment->paid_penalty > 0.001;
                $installment->status = $installment->isFullyPaid()
                    ? self::STATUS_LUNAS
                    : ($paidAny ? 'Sebagian' : self::STATUS_BELUM_LUNAS);
                $installment->paid_at = $installment->status === self::STATUS_LUNAS
                    ? ($installment->paid_at ?? now())
                    : null;
                $installment->save();
            }

            if ($cash > 0.001) {
                $advanceTotal = round($cash, 2);
                $cash = 0.0;
                $allocations[] = [
                    'installment_id' => null,
                    'loan_penalty_id' => null,
                    'component' => 'advance',
                    'amount' => $advanceTotal,
                ];
            }

            $advanceBalance = round($advanceBalance + $advanceTotal, 2);

            $payment = $loan->payments()->create([
                'installment_id' => $firstInstallmentId,
                'amount' => $amount,
                'principal_amount' => $principalTotal,
                'interest_amount' => $interestTotal,
                'penalty_amount' => $penaltyTotal,
                'advance_amount' => $advanceTotal,
                'interest_receivable_amount' => $interestReceivableTotal,
                'type' => 'payment',
                'paid_at' => now(),
                'reference' => $reference,
            ]);

            foreach ($allocations as $allocation) {
                $payment->allocations()->create($allocation);
            }

            $loan->outstanding = $outstanding;
            $loan->accrued_interest = round(max(0, $remainingAccrued), 2);
            $loan->penalty_outstanding = $penaltyOutstanding;
            $loan->advance_balance = $advanceBalance;

            $hasUnpaid = $loan->installments()
                ->whereIn('status', [self::STATUS_BELUM_LUNAS, 'Sebagian'])
                ->exists();
            $loan->status = $outstanding <= 0.001 && ! $hasUnpaid
                ? self::STATUS_LUNAS
                : self::STATUS_AKTIF;
            $loan->save();
            $this->servicing->refreshDelinquency($loan, now());

            if ($loan->status === self::STATUS_LUNAS) {
                $this->provisions->release($loan, now(), 'PAY-'.$payment->id);
            }

            $this->gls->recordPayment($loan, $payment);
            $this->banking->recordPayment($loan, $payment, $bank, $account, $tellerId);

            $installmentNumbers = collect($allocations)
                ->pluck('installment_id')
                ->filter()
                ->unique()
                ->map(fn (mixed $id): ?int => $allInstallments->firstWhere('id', (int) $id)?->number)
                ->filter()
                ->sort()
                ->values()
                ->all();

            return [
                'payment' => $payment,
                'installment' => $firstInstallmentId === null ? null : Installment::query()->find($firstInstallmentId),
                'installment_numbers' => $installmentNumbers,
                'status' => $loan->status,
            ];
        });

        $payment = $result['payment'];
        $installment = $result['installment'];

        $this->audit->log('loan.payment_recorded', Loan::class, $loanId, array_merge([
            'payment_id' => $payment->id,
            'installment_id' => $installment?->id,
            'installment_numbers' => $result['installment_numbers'],
            'amount' => $payment->amount,
            'principal_amount' => $payment->principal_amount,
            'interest_amount' => $payment->interest_amount,
            'penalty_amount' => $payment->penalty_amount,
            'advance_amount' => $payment->advance_amount,
            'reference' => $payment->reference,
        ], $auditMeta), $tellerId);

        return [
            'id' => $payment->id,
            'installment_number' => $installment?->number,
            'installment_numbers' => $result['installment_numbers'],
            'amount' => $payment->amount,
            'principal_amount' => $payment->principal_amount,
            'interest_amount' => $payment->interest_amount,
            'penalty_amount' => $payment->penalty_amount,
            'advance_amount' => $payment->advance_amount,
            'paid_at' => $payment->paid_at->toISOString(),
            'reference' => $payment->reference,
            'status' => $result['status'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payoffQuote(int $loanId): array
    {
        $loan = Loan::query()->with('product')->findOrFail($loanId);

        if ($loan->status !== self::STATUS_AKTIF) {
            throw new RuntimeException('Pelunasan hanya dapat dilakukan untuk pinjaman aktif.');
        }

        $principal = round((float) $loan->outstanding, 2);
        $accruedInterest = round((float) $loan->accrued_interest, 2);
        $penalty = round((float) $loan->penalty_outstanding, 2);

        return [
            'loan_id' => $loan->id,
            'as_of' => now()->toDateString(),
            'principal' => $principal,
            'accrued_interest' => $accruedInterest,
            'penalty' => $penalty,
            'total' => round($principal + $accruedInterest + $penalty, 2),
            'advance_balance' => round((float) $loan->advance_balance, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function payoffQuoteForChannel(int $channelUserId, int $loanId): array
    {
        $loan = $this->loanForCustomer($channelUserId, $loanId);

        return $this->payoffQuote($loan->id);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function payoff(int $loanId, array $data, int $tellerId): array
    {
        $this->assertActorCan($tellerId, 'lns.payment');

        return $this->applyPayoff($loanId, $data, $tellerId);
    }

    /**
     * @return array<string, mixed>
     */
    public function payoffForChannel(int $channelUserId, int $loanId): array
    {
        $loan = $this->loanForCustomer($channelUserId, $loanId);

        return $this->applyPayoff($loan->id, ['reference' => 'CHN-PAYOFF-'.strtoupper(Str::random(12))], null, ['channel_user_id' => $channelUserId]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $auditMeta
     * @return array<string, mixed>
     */
    private function applyPayoff(int $loanId, array $data, ?int $tellerId, array $auditMeta = []): array
    {
        $result = DB::transaction(function () use ($loanId, $data, $tellerId): array {
            $loan = Loan::query()->whereKey($loanId)->with('product')->lockForUpdate()->firstOrFail();

            if ($loan->status !== self::STATUS_AKTIF) {
                throw new RuntimeException('Pelunasan hanya dapat dilakukan untuk pinjaman aktif.');
            }

            $principalDue = round((float) $loan->outstanding, 2);
            $accrued = round((float) $loan->accrued_interest, 2);
            $penaltyDue = round((float) $loan->penalty_outstanding, 2);
            $total = round($principalDue + $accrued + $penaltyDue, 2);

            if ($total <= 0.001) {
                throw new RuntimeException('Tidak ada kewajiban yang perlu dilunasi.');
            }

            $amount = round((float) ($data['amount'] ?? $total), 2);

            if ($amount + 0.01 < $total) {
                throw new RuntimeException('Nominal pelunasan kurang dari kewajiban pelunasan.');
            }

            $reference = (string) ($data['reference'] ?? 'PAYOFF-'.strtoupper(Str::random(10)));

            if (Payment::query()->where('reference', $reference)->exists()) {
                throw new RuntimeException('Referensi pembayaran sudah digunakan.');
            }

            $bank = $this->banking->lockBankAccount();
            $account = $this->banking->lockCustomerAccount($loan->customer);
            $this->banking->assertCustomerSufficient($account, $amount);

            $installments = $loan->installments()
                ->whereIn('status', [self::STATUS_BELUM_LUNAS, 'Sebagian'])
                ->orderBy('number')
                ->get();

            $allocations = [];
            $penaltyAllocated = 0.0;
            $interestAllocated = 0.0;
            $principalAllocated = 0.0;
            $firstInstallmentId = null;

            foreach ($installments as $installment) {
                foreach ($installment->penalties()->where('status', 'Outstanding')->orderBy('date')->orderBy('id')->get() as $penalty) {
                    $outstandingPenalty = $penalty->outstandingAmount();

                    if ($outstandingPenalty <= 0.001) {
                        continue;
                    }

                    $penalty->update([
                        'paid_amount' => $penalty->amount,
                        'status' => 'Paid',
                        'paid_at' => now(),
                    ]);

                    $installment->paid_penalty = round((float) $installment->paid_penalty + $outstandingPenalty, 2);
                    $installment->penalty_outstanding = round(max(0, (float) $installment->penalty_outstanding - $outstandingPenalty), 2);
                    $penaltyAllocated = round($penaltyAllocated + $outstandingPenalty, 2);
                    $allocations[] = [
                        'installment_id' => $installment->id,
                        'loan_penalty_id' => $penalty->id,
                        'component' => 'penalty',
                        'amount' => $outstandingPenalty,
                    ];
                    $firstInstallmentId ??= $installment->id;
                }
            }

            $penaltyDifference = round($penaltyDue - $penaltyAllocated, 2);

            if ($penaltyDifference > 0.001) {
                $allocations[] = [
                    'installment_id' => null,
                    'loan_penalty_id' => null,
                    'component' => 'penalty',
                    'amount' => $penaltyDifference,
                ];
                $penaltyAllocated = round($penaltyAllocated + $penaltyDifference, 2);
            }

            $remainingInterest = $accrued;

            foreach ($installments as $installment) {
                if ($remainingInterest <= 0.001) {
                    break;
                }

                $billInterest = $installment->remainingInterest();

                if ($billInterest <= 0.001) {
                    continue;
                }

                $pay = round(min($remainingInterest, $billInterest), 2);
                $installment->paid_interest = round((float) $installment->paid_interest + $pay, 2);
                $allocations[] = [
                    'installment_id' => $installment->id,
                    'loan_penalty_id' => null,
                    'component' => 'interest',
                    'amount' => $pay,
                ];
                $firstInstallmentId ??= $installment->id;
                $interestAllocated = round($interestAllocated + $pay, 2);
                $remainingInterest = round($remainingInterest - $pay, 2);
            }

            if ($remainingInterest > 0.001) {
                $allocations[] = [
                    'installment_id' => null,
                    'loan_penalty_id' => null,
                    'component' => 'interest',
                    'amount' => $remainingInterest,
                ];
                $interestAllocated = round($interestAllocated + $remainingInterest, 2);
            }

            foreach ($installments as $installment) {
                $remainingPrincipal = $installment->remainingPrincipal();

                if ($remainingPrincipal <= 0.001) {
                    continue;
                }

                $installment->paid_principal = (float) $installment->principal;
                $allocations[] = [
                    'installment_id' => $installment->id,
                    'loan_penalty_id' => null,
                    'component' => 'principal',
                    'amount' => $remainingPrincipal,
                ];
                $firstInstallmentId ??= $installment->id;
                $principalAllocated = round($principalAllocated + $remainingPrincipal, 2);
            }

            $principalDifference = round($principalDue - $principalAllocated, 2);

            if ($principalDifference > 0.001) {
                $allocations[] = [
                    'installment_id' => null,
                    'loan_penalty_id' => null,
                    'component' => 'principal',
                    'amount' => $principalDifference,
                ];
                $principalAllocated = round($principalAllocated + $principalDifference, 2);
            }

            foreach ($installments as $installment) {
                $installment->status = self::STATUS_LUNAS;
                $installment->paid_at = now();
                $installment->save();
            }

            $excess = round(max(0, $amount - $total), 2);

            $payment = $loan->payments()->create([
                'installment_id' => $firstInstallmentId,
                'amount' => $amount,
                'principal_amount' => $principalAllocated,
                'interest_amount' => $interestAllocated,
                'penalty_amount' => $penaltyAllocated,
                'advance_amount' => $excess,
                'interest_receivable_amount' => $interestAllocated,
                'type' => 'payoff',
                'paid_at' => now(),
                'reference' => $reference,
            ]);

            foreach ($allocations as $allocation) {
                $payment->allocations()->create($allocation);
            }

            if ($excess > 0.001) {
                $payment->allocations()->create([
                    'installment_id' => null,
                    'loan_penalty_id' => null,
                    'component' => 'advance',
                    'amount' => $excess,
                ]);
            }

            $loan->update([
                'status' => self::STATUS_LUNAS,
                'outstanding' => 0,
                'accrued_interest' => 0,
                'penalty_outstanding' => 0,
                'advance_balance' => round((float) $loan->advance_balance + $excess, 2),
                'days_past_due' => 0,
                'collectibility' => 'Lancar',
            ]);

            $this->provisions->release($loan, now(), 'PAYOFF-'.$payment->id);
            $this->gls->recordPayment($loan, $payment);
            $this->banking->recordPayment($loan, $payment, $bank, $account, $tellerId);

            return ['payment' => $payment, 'loan' => $loan];
        });

        $payment = $result['payment'];

        $this->audit->log('loan.paid_off', Loan::class, $loanId, array_merge([
            'payment_id' => $payment->id,
            'amount' => $payment->amount,
            'reference' => $payment->reference,
        ], $auditMeta), $tellerId);

        return [
            'id' => $payment->id,
            'amount' => $payment->amount,
            'principal_amount' => $payment->principal_amount,
            'interest_amount' => $payment->interest_amount,
            'penalty_amount' => $payment->penalty_amount,
            'advance_amount' => $payment->advance_amount,
            'paid_at' => $payment->paid_at->toISOString(),
            'reference' => $payment->reference,
            'status' => $result['loan']->status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function reversePayment(int $paymentId, string $reason, int $actorId): array
    {
        $this->assertActorCan($actorId, 'lns.reverse');

        if (! filled($reason)) {
            throw new RuntimeException('Alasan pembatalan pembayaran wajib diisi.');
        }

        $result = DB::transaction(function () use ($paymentId, $reason, $actorId): array {
            $payment = Payment::query()->with(['loan.product', 'allocations', 'reversal'])->lockForUpdate()->findOrFail($paymentId);

            if ($payment->reversal !== null) {
                throw new RuntimeException('Pembayaran sudah dibatalkan.');
            }

            $loan = Loan::query()->whereKey($payment->loan_id)->with('product')->lockForUpdate()->firstOrFail();

            if ($loan->status === self::STATUS_DIHAPUSKAN) {
                throw new RuntimeException('Pembayaran pada pinjaman yang dihapuskan tidak dapat dibatalkan.');
            }

            $bank = $this->banking->lockBankAccount();
            $account = $this->banking->lockCustomerAccount($loan->customer);

            $reversal = $payment->reversal()->create([
                'reversed_by' => $actorId,
                'amount' => $payment->amount,
                'reason' => $reason,
                'reversed_at' => now(),
            ]);

            $principalTotal = 0.0;
            $penaltyTotal = 0.0;
            $advanceTotal = 0.0;
            $touchedInstallmentIds = [];

            foreach ($payment->allocations as $allocation) {
                $amount = round((float) $allocation->amount, 2);
                $component = $allocation->component;

                if ($component === 'penalty' && $allocation->loan_penalty_id !== null) {
                    $penalty = $allocation->penalty;

                    if ($penalty !== null) {
                        $newPaid = round(max(0, (float) $penalty->paid_amount - $amount), 2);
                        $fullyPaid = $newPaid >= (float) $penalty->amount - 0.001;
                        $penalty->update([
                            'paid_amount' => $newPaid,
                            'status' => $fullyPaid ? 'Paid' : 'Outstanding',
                            'paid_at' => $fullyPaid ? ($penalty->paid_at ?? now()) : null,
                        ]);
                    }

                    if ($allocation->installment_id !== null) {
                        $installment = Installment::query()->find($allocation->installment_id);

                        if ($installment !== null) {
                            $installment->paid_penalty = round(max(0, (float) $installment->paid_penalty - $amount), 2);
                            $installment->penalty_outstanding = round((float) $installment->penalty_outstanding + $amount, 2);
                            $installment->save();
                            $touchedInstallmentIds[] = $installment->id;
                        }
                    }

                    $penaltyTotal = round($penaltyTotal + $amount, 2);
                } elseif ($component === 'interest') {
                    if ($allocation->installment_id !== null) {
                        $installment = Installment::query()->find($allocation->installment_id);

                        if ($installment !== null) {
                            $installment->paid_interest = round(max(0, (float) $installment->paid_interest - $amount), 2);
                            $installment->save();
                            $touchedInstallmentIds[] = $installment->id;
                        }
                    }
                } elseif ($component === 'principal') {
                    if ($allocation->installment_id !== null) {
                        $installment = Installment::query()->find($allocation->installment_id);

                        if ($installment !== null) {
                            $installment->paid_principal = round(max(0, (float) $installment->paid_principal - $amount), 2);
                            $installment->save();
                            $touchedInstallmentIds[] = $installment->id;
                        }
                    }

                    $principalTotal = round($principalTotal + $amount, 2);
                } elseif ($component === 'advance') {
                    $advanceTotal = round($advanceTotal + $amount, 2);
                }
            }

            foreach (array_unique($touchedInstallmentIds) as $installmentId) {
                $installment = Installment::query()->find($installmentId);

                if ($installment === null) {
                    continue;
                }

                $paidAny = (float) $installment->paid_principal > 0.001
                    || (float) $installment->paid_interest > 0.001
                    || (float) $installment->paid_penalty > 0.001;
                $installment->status = $installment->isFullyPaid()
                    ? self::STATUS_LUNAS
                    : ($paidAny ? 'Sebagian' : self::STATUS_BELUM_LUNAS);
                $installment->paid_at = $installment->status === self::STATUS_LUNAS
                    ? $installment->paid_at
                    : null;
                $installment->save();
            }

            $loan->outstanding = round((float) $loan->outstanding + $principalTotal, 2);
            $loan->penalty_outstanding = round((float) $loan->penalty_outstanding + $penaltyTotal, 2);
            $loan->accrued_interest = round((float) $loan->accrued_interest + (float) $payment->interest_receivable_amount, 2);
            $loan->advance_balance = round(max(0, (float) $loan->advance_balance - $advanceTotal), 2);

            if ($loan->status === self::STATUS_LUNAS) {
                $loan->status = self::STATUS_AKTIF;
            }

            $loan->save();

            $this->gls->recordReversal($payment, $reversal);
            $this->banking->recordReversal($loan, $payment, $reversal, $bank, $account, $actorId);

            return ['reversal' => $reversal, 'loan' => $loan];
        });

        $reversal = $result['reversal'];

        $this->audit->log('loan.payment_reversed', Loan::class, $result['loan']->id, [
            'payment_id' => $paymentId,
            'reversal_id' => $reversal->id,
            'amount' => $reversal->amount,
            'reason' => $reversal->reason,
        ], $actorId);

        return [
            'id' => $reversal->id,
            'payment_id' => $reversal->payment_id,
            'amount' => $reversal->amount,
            'reason' => $reversal->reason,
            'reversed_at' => $reversal->reversed_at->toISOString(),
            'loan_status' => $result['loan']->status,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function requestRestructure(int $loanId, array $data, int $requesterId): array
    {
        $this->assertActorCan($requesterId, 'lns.restructure');

        $type = (string) ($data['type'] ?? 'Reschedule');
        $newTenor = (int) ($data['new_tenor_months'] ?? 0);
        $newRate = (float) ($data['new_interest_rate'] ?? 0);
        $reason = trim((string) ($data['reason'] ?? ''));

        if ($newTenor < 1) {
            throw new RuntimeException('Tenor baru harus lebih dari nol.');
        }

        if ($newRate < 0) {
            throw new RuntimeException('Suku bunga baru tidak valid.');
        }

        if ($reason === '') {
            throw new RuntimeException('Alasan restrukturisasi wajib diisi.');
        }

        $request = DB::transaction(function () use ($loanId, $type, $newTenor, $newRate, $reason, $requesterId): LoanRestructureRequest {
            $loan = Loan::query()->whereKey($loanId)->lockForUpdate()->firstOrFail();
            $this->assertRestructureLoanEligible($loan);

            if ($loan->restructureRequests()->where('status', self::REQUEST_STATUS_PENDING)->exists()) {
                throw new RuntimeException('Masih ada pengajuan restrukturisasi yang menunggu persetujuan.');
            }

            return $loan->restructureRequests()->create([
                'type' => $type,
                'new_tenor_months' => $newTenor,
                'new_interest_rate' => $newRate,
                'reason' => $reason,
                'status' => self::REQUEST_STATUS_PENDING,
                'requested_by' => $requesterId,
            ]);
        });

        $this->audit->log('loan.restructure_requested', Loan::class, $loanId, [
            'request_id' => $request->id,
            'new_tenor_months' => $newTenor,
            'new_interest_rate' => $newRate,
            'reason' => $reason,
        ], $requesterId);

        return $this->restructureRequestArray($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function approveRestructure(int $requestId, int $approverId): array
    {
        $this->assertActorCan($approverId, 'lns.restructure');

        $result = DB::transaction(function () use ($requestId, $approverId): array {
            $request = LoanRestructureRequest::query()->whereKey($requestId)->lockForUpdate()->firstOrFail();
            $this->assertRequestPending($request->status);
            $this->assertDifferentActor((int) $request->requested_by, $approverId);

            $loan = Loan::query()->whereKey($request->loan_id)->with('product')->lockForUpdate()->firstOrFail();
            $restructure = $this->applyRestructure($loan, [
                'type' => $request->type,
                'new_tenor_months' => (int) $request->new_tenor_months,
                'new_interest_rate' => (float) $request->new_interest_rate,
                'reason' => $request->reason,
            ], $approverId);

            $request->update([
                'status' => self::REQUEST_STATUS_APPROVED,
                'approved_by' => $approverId,
                'processed_at' => now(),
            ]);

            return ['request' => $request, 'restructure' => $restructure];
        });

        $request = $result['request'];
        $restructure = $result['restructure'];

        $this->audit->log('loan.restructured', Loan::class, (int) $request->loan_id, [
            'request_id' => $request->id,
            'restructure_id' => $restructure->id,
            'requested_by' => $request->requested_by,
            'new_tenor_months' => $restructure->new_tenor_months,
            'new_interest_rate' => $restructure->new_interest_rate,
            'reason' => $restructure->reason,
        ], $approverId);

        return [
            'request_id' => $request->id,
            'id' => $restructure->id,
            'loan_id' => $restructure->loan_id,
            'new_tenor_months' => $restructure->new_tenor_months,
            'new_interest_rate' => $restructure->new_interest_rate,
            'reason' => $restructure->reason,
            'restructured_at' => $restructure->restructured_at->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rejectRestructure(int $requestId, string $reason, int $approverId): array
    {
        $this->assertActorCan($approverId, 'lns.restructure');

        $reason = trim($reason);

        if ($reason === '') {
            throw new RuntimeException('Alasan penolakan wajib diisi.');
        }

        $request = DB::transaction(function () use ($requestId, $reason, $approverId): LoanRestructureRequest {
            $request = LoanRestructureRequest::query()->whereKey($requestId)->lockForUpdate()->firstOrFail();
            $this->assertRequestPending($request->status);
            $this->assertDifferentActor((int) $request->requested_by, $approverId);

            $request->update([
                'status' => self::REQUEST_STATUS_REJECTED,
                'approved_by' => $approverId,
                'rejection_reason' => $reason,
                'processed_at' => now(),
            ]);

            return $request->refresh();
        });

        $this->audit->log('loan.restructure_rejected', Loan::class, (int) $request->loan_id, [
            'request_id' => $request->id,
            'rejection_reason' => $reason,
        ], $approverId);

        return $this->restructureRequestArray($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function requestWriteOff(int $loanId, string $reason, int $requesterId): array
    {
        $this->assertActorCan($requesterId, 'lns.write_off');

        $reason = trim($reason);

        if ($reason === '') {
            throw new RuntimeException('Alasan penghapusan piutang wajib diisi.');
        }

        $request = DB::transaction(function () use ($loanId, $reason, $requesterId): LoanWriteOffRequest {
            $loan = Loan::query()->whereKey($loanId)->lockForUpdate()->firstOrFail();
            $this->assertWriteOffLoanEligible($loan);

            if ($loan->writeOffRequests()->where('status', self::REQUEST_STATUS_PENDING)->exists()) {
                throw new RuntimeException('Masih ada pengajuan penghapusan piutang yang menunggu persetujuan.');
            }

            return $loan->writeOffRequests()->create([
                'reason' => $reason,
                'status' => self::REQUEST_STATUS_PENDING,
                'requested_by' => $requesterId,
            ]);
        });

        $this->audit->log('loan.write_off_requested', Loan::class, $loanId, [
            'request_id' => $request->id,
            'reason' => $reason,
        ], $requesterId);

        return $this->writeOffRequestArray($request);
    }

    /**
     * @return array<string, mixed>
     */
    public function approveWriteOff(int $requestId, int $approverId): array
    {
        $this->assertActorCan($approverId, 'lns.write_off');

        $result = DB::transaction(function () use ($requestId, $approverId): array {
            $request = LoanWriteOffRequest::query()->whereKey($requestId)->lockForUpdate()->firstOrFail();
            $this->assertRequestPending($request->status);
            $this->assertDifferentActor((int) $request->requested_by, $approverId);

            $loan = Loan::query()->whereKey($request->loan_id)->with('product')->lockForUpdate()->firstOrFail();
            $writeOff = $this->applyWriteOff($loan, $request->reason, $approverId);

            $request->update([
                'status' => self::REQUEST_STATUS_APPROVED,
                'approved_by' => $approverId,
                'processed_at' => now(),
            ]);

            return ['request' => $request, 'write_off' => $writeOff, 'loan' => $loan];
        });

        $request = $result['request'];
        $writeOff = $result['write_off'];
        $loan = $result['loan'];

        $this->audit->log('loan.written_off', Loan::class, (int) $loan->id, [
            'request_id' => $request->id,
            'write_off_id' => $writeOff->id,
            'requested_by' => $request->requested_by,
            'amount' => $writeOff->amount,
            'principal_amount' => $writeOff->principal_amount,
            'interest_amount' => $writeOff->interest_amount,
            'penalty_amount' => $writeOff->penalty_amount,
            'reason' => $writeOff->reason,
        ], $approverId);

        return [
            'request_id' => $request->id,
            'id' => $writeOff->id,
            'loan_id' => $loan->id,
            'amount' => $writeOff->amount,
            'principal_amount' => $writeOff->principal_amount,
            'interest_amount' => $writeOff->interest_amount,
            'penalty_amount' => $writeOff->penalty_amount,
            'reason' => $writeOff->reason,
            'written_off_at' => $writeOff->written_off_at->toISOString(),
            'status' => $loan->status,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rejectWriteOff(int $requestId, string $reason, int $approverId): array
    {
        $this->assertActorCan($approverId, 'lns.write_off');

        $reason = trim($reason);

        if ($reason === '') {
            throw new RuntimeException('Alasan penolakan wajib diisi.');
        }

        $request = DB::transaction(function () use ($requestId, $reason, $approverId): LoanWriteOffRequest {
            $request = LoanWriteOffRequest::query()->whereKey($requestId)->lockForUpdate()->firstOrFail();
            $this->assertRequestPending($request->status);
            $this->assertDifferentActor((int) $request->requested_by, $approverId);

            $request->update([
                'status' => self::REQUEST_STATUS_REJECTED,
                'approved_by' => $approverId,
                'rejection_reason' => $reason,
                'processed_at' => now(),
            ]);

            return $request->refresh();
        });

        $this->audit->log('loan.write_off_rejected', Loan::class, (int) $request->loan_id, [
            'request_id' => $request->id,
            'rejection_reason' => $reason,
        ], $approverId);

        return $this->writeOffRequestArray($request);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function applyRestructure(Loan $loan, array $data, int $approverId): LoanRestructure
    {
        $this->assertRestructureLoanEligible($loan);

        $newTenor = (int) $data['new_tenor_months'];
        $newRate = (float) $data['new_interest_rate'];
        $reason = (string) $data['reason'];

        $unpaid = $loan->installments()
            ->whereIn('status', [self::STATUS_BELUM_LUNAS, 'Sebagian'])
            ->orderBy('number')
            ->get();

        $oldOutstanding = round((float) $loan->outstanding, 2);
        $oldRate = (float) $loan->interest_rate;
        $oldTenor = (int) $loan->tenor_months;
        $paidCount = $loan->installments()->where('status', self::STATUS_LUNAS)->count();
        $maxNumber = (int) $loan->installments()->max('number');

        foreach ($unpaid as $installment) {
            $installment->update(['status' => 'Dibatalkan', 'paid_at' => null]);
        }

        $amountCents = (int) round($oldOutstanding * 100);
        $principalCents = intdiv($amountCents, $newTenor);
        $remainderCents = $amountCents % $newTenor;
        $interest = round($oldOutstanding * $newRate / 100, 2);

        for ($number = 1; $number <= $newTenor; $number++) {
            $principal = round(($principalCents + ($number === $newTenor ? $remainderCents : 0)) / 100, 2);

            $loan->installments()->create([
                'number' => $maxNumber + $number,
                'due_date' => now()->addMonths($number)->toDateString(),
                'amount' => round($principal + $interest, 2),
                'principal' => $principal,
                'interest' => $interest,
                'status' => self::STATUS_BELUM_LUNAS,
            ]);
        }

        $loan->update([
            'interest_rate' => $newRate,
            'tenor_months' => $paidCount + $newTenor,
            'is_restructured' => true,
        ]);

        return $loan->restructures()->create([
            'type' => $data['type'] ?? 'Reschedule',
            'old_tenor_months' => $oldTenor,
            'new_tenor_months' => $newTenor,
            'old_interest_rate' => $oldRate,
            'new_interest_rate' => $newRate,
            'old_outstanding' => $oldOutstanding,
            'new_outstanding' => $oldOutstanding,
            'reason' => $reason,
            'approved_by' => $approverId,
            'restructured_at' => now(),
        ]);
    }

    private function applyWriteOff(Loan $loan, string $reason, int $approverId): LoanWriteOff
    {
        $this->assertWriteOffLoanEligible($loan);

        $principal = round((float) $loan->outstanding, 2);
        $interest = round((float) $loan->accrued_interest, 2);
        $penalty = round((float) $loan->penalty_outstanding, 2);
        $total = round($principal + $interest + $penalty, 2);

        if ($total <= 0.001) {
            throw new RuntimeException('Tidak ada piutang yang dapat dihapuskan.');
        }

        $writeOff = $loan->writeOffs()->create([
            'amount' => $total,
            'principal_amount' => $principal,
            'interest_amount' => $interest,
            'penalty_amount' => $penalty,
            'reason' => $reason,
            'approved_by' => $approverId,
            'written_off_at' => now(),
        ]);

        foreach ($loan->installments()
            ->whereIn('status', [self::STATUS_BELUM_LUNAS, 'Sebagian'])
            ->get() as $installment) {
            $installment->update([
                'status' => self::STATUS_DIHAPUSKAN,
                'penalty_outstanding' => 0,
                'paid_at' => null,
            ]);
        }

        $loan->penalties()->where('status', 'Outstanding')->update(['status' => 'Waived']);

        $loan->update([
            'status' => self::STATUS_DIHAPUSKAN,
            'outstanding' => 0,
            'accrued_interest' => 0,
            'penalty_outstanding' => 0,
            'written_off_at' => now(),
        ]);

        $this->provisions->release($loan, $writeOff->written_off_at, 'WO-'.$writeOff->id);
        $this->gls->recordWriteOff($loan, $writeOff);

        return $writeOff;
    }

    private function assertRestructureLoanEligible(Loan $loan): void
    {
        if ($loan->status !== self::STATUS_AKTIF) {
            throw new RuntimeException('Restrukturisasi hanya dapat dilakukan untuk pinjaman aktif.');
        }

        if (! $loan->installments()->whereIn('status', [self::STATUS_BELUM_LUNAS, 'Sebagian'])->exists()) {
            throw new RuntimeException('Tidak ada angsuran aktif untuk direstrukturisasi.');
        }
    }

    private function assertWriteOffLoanEligible(Loan $loan): void
    {
        if ($loan->status !== self::STATUS_AKTIF) {
            throw new RuntimeException('Penghapusan piutang hanya dapat dilakukan untuk pinjaman aktif.');
        }

        if ($loan->collectibility !== 'Macet') {
            throw new RuntimeException('Penghapusan piutang hanya dapat dilakukan untuk pinjaman dengan kolektibilitas Macet.');
        }
    }

    private function assertRequestPending(string $status): void
    {
        if ($status !== self::REQUEST_STATUS_PENDING) {
            throw new RuntimeException('Pengajuan sudah diproses.');
        }
    }

    private function assertDifferentActor(int $requesterId, int $approverId): void
    {
        if ($requesterId === $approverId) {
            throw new RuntimeException('Pengaju dan penyetuju harus aktor yang berbeda.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function restructureRequestArray(LoanRestructureRequest $request): array
    {
        return [
            'id' => $request->id,
            'loan_id' => $request->loan_id,
            'type' => $request->type,
            'new_tenor_months' => $request->new_tenor_months,
            'new_interest_rate' => $request->new_interest_rate,
            'reason' => $request->reason,
            'status' => $request->status,
            'requested_by' => $request->requested_by,
            'approved_by' => $request->approved_by,
            'rejection_reason' => $request->rejection_reason,
            'processed_at' => $request->processed_at?->toISOString(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function writeOffRequestArray(LoanWriteOffRequest $request): array
    {
        return [
            'id' => $request->id,
            'loan_id' => $request->loan_id,
            'reason' => $request->reason,
            'status' => $request->status,
            'requested_by' => $request->requested_by,
            'approved_by' => $request->approved_by,
            'rejection_reason' => $request->rejection_reason,
            'processed_at' => $request->processed_at?->toISOString(),
        ];
    }

    /**
     * @return array{level: int, required: int, members: int}
     */
    private function approvalRequirements(int $level): array
    {
        $defaults = [
            1 => ['approvals' => 1, 'members' => 1],
            2 => ['approvals' => 2, 'members' => 2],
            3 => ['approvals' => 2, 'members' => 3],
        ];
        $default = $defaults[$level] ?? $defaults[3];

        return [
            'level' => $level,
            'required' => (int) SystemParameter::value("approval_level_{$level}_approvals", $default['approvals']),
            'members' => (int) SystemParameter::value("approval_level_{$level}_members", $default['members']),
        ];
    }

    private function assertActorCan(int $actorId, string $permission): void
    {
        $user = User::query()->find($actorId);

        if ($user === null || ! $user->can($permission)) {
            throw new RuntimeException('Aktor tidak memiliki kewenangan untuk aksi ini.');
        }
    }

    private function loanForCustomer(int $channelUserId, int $loanId): Loan
    {
        return Loan::query()
            ->whereHas('customer', fn ($query) => $query->where('channel_user_id', $channelUserId))
            ->findOrFail($loanId);
    }

    private function rejectionReason(Loan $loan): ?string
    {
        if ($loan->status !== self::STATUS_DITOLAK) {
            return null;
        }

        $verification = $loan->verifications->sortByDesc('id')->first();
        if ($verification?->decision === self::DECISION_TOLAK && filled($verification->reason)) {
            return $verification->reason;
        }

        $rejectedApproval = $loan->approvals->where('decision', self::DECISION_TOLAK)->sortByDesc('id')->first();
        if ($rejectedApproval !== null) {
            return 'Ditolak pada tahap persetujuan.';
        }

        return null;
    }

    /**
     * @return array<int, array{key: string, label: string, state: string, at: ?string, note: ?string}>
     */
    private function timeline(Loan $loan): array
    {
        $verification = $loan->verifications->sortByDesc('id')->first();
        $analysis = $loan->analyses->sortByDesc('id')->first();
        $approval = $loan->approvals->sortByDesc('id')->first();
        $rejected = $loan->status === self::STATUS_DITOLAK;
        $rejectionReason = $this->rejectionReason($loan);
        $rejectedAtVerification = $rejected && $verification?->decision === self::DECISION_TOLAK;
        $rejectedAtApproval = $rejected && ! $rejectedAtVerification;

        $approved = in_array($loan->status, [self::STATUS_DISETUJUI, self::STATUS_AKTIF, self::STATUS_LUNAS], true);
        $disbursed = in_array($loan->status, [self::STATUS_AKTIF, self::STATUS_LUNAS], true);

        $steps = [
            [
                'key' => 'diajukan',
                'label' => 'Diajukan',
                'at' => $loan->applied_at?->toISOString(),
                'done' => $loan->applied_at !== null,
                'rejected' => false,
                'note' => null,
            ],
            [
                'key' => 'verifikasi',
                'label' => 'Verifikasi Awal',
                'at' => $verification?->created_at?->toISOString(),
                'done' => ($verification !== null && $verification->decision === self::DECISION_DITERUSKAN)
                    || in_array($loan->status, [self::STATUS_ANALISIS, self::STATUS_DISETUJUI, self::STATUS_AKTIF, self::STATUS_LUNAS], true),
                'rejected' => $rejectedAtVerification,
                'note' => $rejectedAtVerification ? $rejectionReason : null,
            ],
            [
                'key' => 'analisis',
                'label' => 'Analisis Kelayakan',
                'at' => $analysis?->created_at?->toISOString(),
                'done' => $analysis !== null || $approved,
                'rejected' => false,
                'note' => $analysis?->recommendation,
            ],
            [
                'key' => 'persetujuan',
                'label' => 'Persetujuan',
                'at' => $approval?->created_at?->toISOString(),
                'done' => $approved,
                'rejected' => $rejectedAtApproval,
                'note' => $rejectedAtApproval ? $rejectionReason : null,
            ],
            [
                'key' => 'akad',
                'label' => 'Akad',
                'at' => $loan->akad?->signed_at?->toISOString(),
                'done' => $loan->akad !== null || $disbursed,
                'rejected' => false,
                'note' => null,
            ],
            [
                'key' => 'dicairkan',
                'label' => 'Dicairkan',
                'at' => $loan->disbursed_at?->toISOString(),
                'done' => $loan->disbursed_at !== null || $disbursed,
                'rejected' => false,
                'note' => null,
            ],
        ];

        $currentAssigned = false;

        return array_map(function (array $step) use ($rejected, &$currentAssigned): array {
            $rejectedStep = (bool) $step['rejected'];
            unset($step['rejected']);

            if ($step['done']) {
                $state = 'done';
            } elseif ($rejectedStep) {
                $state = 'rejected';
                $currentAssigned = true;
            } elseif ($rejected) {
                $state = 'pending';
            } elseif (! $currentAssigned) {
                $state = 'current';
                $currentAssigned = true;
            } else {
                $state = 'pending';
            }

            return [
                'key' => $step['key'],
                'label' => $step['label'],
                'state' => $state,
                'at' => $step['at'],
                'note' => $step['note'],
            ];
        }, $steps);
    }

    /**
     * @return array<string, mixed>
     */
    private function loanArray(Loan $loan): array
    {
        return [
            'id' => $loan->id,
            'customer_id' => $loan->customer_id,
            'product' => $loan->product?->name,
            'product_id' => $loan->loan_product_id,
            'amount' => $loan->amount,
            'tenor_months' => $loan->tenor_months,
            'purpose' => $loan->purpose,
            'interest_rate' => $loan->interest_rate,
            'status' => $loan->status,
            'outstanding' => $loan->outstanding,
            'accrued_interest' => $loan->accrued_interest,
            'penalty_outstanding' => $loan->penalty_outstanding,
            'advance_balance' => $loan->advance_balance,
            'days_past_due' => $loan->days_past_due,
            'collectibility' => $loan->collectibility,
            'written_off_at' => $loan->written_off_at?->toDateString(),
            'applied_at' => $loan->applied_at?->toDateString(),
            'approved_at' => $loan->approved_at?->toDateString(),
            'disbursed_at' => $loan->disbursed_at?->toDateString(),
        ];
    }

    private function generateInstallments(Loan $loan): void
    {
        if ($loan->installments()->exists()) {
            return;
        }

        $amountCents = (int) round((float) $loan->amount * 100);
        $principalCents = intdiv($amountCents, $loan->tenor_months);
        $remainderCents = $amountCents % $loan->tenor_months;
        $interest = round((float) $loan->amount * (float) $loan->interest_rate / 100, 2);

        for ($number = 1; $number <= $loan->tenor_months; $number++) {
            $principal = ($principalCents + ($number === $loan->tenor_months ? $remainderCents : 0)) / 100;

            $loan->installments()->create([
                'number' => $number,
                'due_date' => now()->addMonths($number)->toDateString(),
                'amount' => round($principal + $interest, 2),
                'principal' => $principal,
                'interest' => $interest,
                'status' => self::STATUS_BELUM_LUNAS,
            ]);
        }
    }

    /**
     * @return array{module: string, name: string, status: string}
     */
    public function summary(): array
    {
        return [
            'module' => 'LNS',
            'name' => 'Loan Management System',
            'status' => 'active',
        ];
    }
}
