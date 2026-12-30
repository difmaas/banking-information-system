<?php

namespace App\Modules\Cis\Services;

use App\Models\User;
use App\Modules\Banking\Services\BankingService;
use App\Modules\Cis\Models\Customer;
use App\Modules\Cis\Models\CustomerDocument;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CisService
{
    public function __construct(
        private readonly AuditLogger $audit,
        private readonly BankingService $banking,
    ) {}

    public function createCustomer(int $channelUserId, array $data): array
    {
        if (blank($data['nik'] ?? null)) {
            throw new \RuntimeException('NIK wajib diisi.');
        }

        $customer = Customer::query()->firstOrCreate(
            ['channel_user_id' => $channelUserId],
            [
                'nik' => $data['nik'],
                'name' => $data['name'] ?? 'Nasabah',
                'email' => $data['email'] ?? 'nasabah'.$channelUserId.'@bis.test',
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'occupation' => $data['occupation'] ?? null,
                'work_duration' => $data['work_duration'] ?? null,
                'monthly_income' => $data['monthly_income'] ?? null,
                'monthly_expense' => $data['monthly_expense'] ?? null,
            ],
        );

        $this->banking->ensureCustomerAccount($customer);

        return $this->profile($channelUserId);
    }

    public function findByChannelUserId(int $channelUserId): Customer
    {
        return Customer::query()->where('channel_user_id', $channelUserId)->firstOrFail();
    }

    public function profile(int $channelUserId): array
    {
        $customer = $this->findByChannelUserId($channelUserId);

        return [
            'id' => $customer->id,
            'channel_user_id' => $customer->channel_user_id,
            'nik' => $customer->nik,
            'name' => $customer->name,
            'email' => $customer->email,
            'phone' => $customer->phone,
            'address' => $customer->address,
            'occupation' => $customer->occupation,
            'work_duration' => $customer->work_duration,
            'monthly_income' => $customer->monthly_income,
            'monthly_expense' => $customer->monthly_expense,
            'collectibility' => $customer->collectibility,
            'kyc_status' => $customer->kyc_status,
            'kyc_risk_level' => $customer->kyc_risk_level,
            'kyc_complete' => $this->kycChecklist($channelUserId)['complete'],
        ];
    }

    public function updateProfile(int $channelUserId, array $data): array
    {
        unset($data['collectibility']);

        $customer = $this->findByChannelUserId($channelUserId);
        $customer->fill($data);
        $customer->save();

        return $this->profile($channelUserId);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function documents(int $channelUserId): array
    {
        $customer = $this->findByChannelUserId($channelUserId);

        return $customer->documents()
            ->orderByDesc('id')
            ->get()
            ->map(fn (CustomerDocument $document): array => [
                'id' => $document->id,
                'type' => $document->type,
                'name' => $document->name,
                'path' => $document->path,
                'size' => $document->size,
                'mime' => $document->mime,
                'uploaded_at' => $document->uploaded_at?->toISOString(),
            ])
            ->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function storeDocument(int $channelUserId, array $data): array
    {
        $customer = $this->findByChannelUserId($channelUserId);
        $document = DB::transaction(fn (): CustomerDocument => $customer->documents()->create([
            'type' => $data['type'],
            'name' => $data['name'],
            'path' => $data['path'],
            'size' => $data['size'] ?? null,
            'mime' => $data['mime'] ?? null,
            'uploaded_at' => now(),
        ]));

        return [
            'id' => $document->id,
            'type' => $document->type,
            'name' => $document->name,
            'path' => $document->path,
            'size' => $document->size,
            'mime' => $document->mime,
            'uploaded_at' => $document->uploaded_at?->toISOString(),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function creditHistory(int $channelUserId): array
    {
        $customer = $this->findByChannelUserId($channelUserId);

        return $customer->creditHistories()
            ->orderByDesc('date')
            ->get()
            ->map(fn ($history): array => [
                'id' => $history->id,
                'institution' => $history->institution,
                'loan_type' => $history->loan_type,
                'amount' => $history->amount,
                'status' => $history->status,
                'date' => $history->date->toDateString(),
            ])
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    public function kycChecklist(int $channelUserId): array
    {
        $customer = $this->findByChannelUserId($channelUserId);
        $items = [
            'identitas' => (bool) $customer->kyc_identity_ok,
            'domisili' => (bool) $customer->kyc_address_ok,
            'dokumen' => (bool) $customer->kyc_documents_ok,
            'skrining_aml' => $customer->aml_checked_at !== null,
            'bukan_pep' => ! $customer->kyc_pep,
            'tidak_terkena_sanksi' => ! $customer->kyc_sanctions,
        ];
        $blocked = (bool) $customer->kyc_pep || (bool) $customer->kyc_sanctions;

        return [
            'customer_id' => $customer->id,
            'status' => $customer->kyc_status,
            'complete' => $items['identitas']
                && $items['domisili']
                && $items['dokumen']
                && $items['skrining_aml']
                && ! $blocked,
            'blocked' => $blocked,
            'risk_level' => $customer->kyc_risk_level,
            'items' => $items,
            'notes' => $customer->kyc_notes,
            'aml_notes' => $customer->aml_notes,
            'verified_at' => $customer->kyc_verified_at?->toISOString(),
            'aml_checked_at' => $customer->aml_checked_at?->toISOString(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function verifyKyc(int $channelUserId, array $data, int $actorId): array
    {
        $this->assertActorCan($actorId, 'cis.kyc');
        $customer = $this->findByChannelUserId($channelUserId);

        $identityOk = filter_var($data['identity_ok'] ?? false, FILTER_VALIDATE_BOOL);
        $addressOk = filter_var($data['address_ok'] ?? false, FILTER_VALIDATE_BOOL);
        $documentsOk = filter_var($data['documents_ok'] ?? false, FILTER_VALIDATE_BOOL);
        $complete = $identityOk && $addressOk && $documentsOk;

        $customer->update([
            'kyc_identity_ok' => $identityOk,
            'kyc_address_ok' => $addressOk,
            'kyc_documents_ok' => $documentsOk,
            'kyc_notes' => $data['notes'] ?? $customer->kyc_notes,
            'kyc_status' => $complete ? 'Terverifikasi' : 'Belum Verifikasi',
            'kyc_verified_at' => $complete ? now() : null,
            'kyc_verified_by' => $complete ? $actorId : null,
        ]);

        $this->audit->log('customer.kyc_verified', Customer::class, $customer->id, [
            'status' => $customer->kyc_status,
            'identity_ok' => $identityOk,
            'address_ok' => $addressOk,
            'documents_ok' => $documentsOk,
        ], $actorId);

        return $this->kycChecklist($channelUserId);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function screenAml(int $channelUserId, array $data, int $actorId): array
    {
        $this->assertActorCan($actorId, 'cis.kyc');
        $customer = $this->findByChannelUserId($channelUserId);

        $pep = filter_var($data['pep'] ?? false, FILTER_VALIDATE_BOOL);
        $sanctions = filter_var($data['sanctions'] ?? false, FILTER_VALIDATE_BOOL);
        $riskLevel = (string) ($data['risk_level'] ?? $customer->kyc_risk_level ?? 'Sedang');

        if (! in_array($riskLevel, ['Rendah', 'Sedang', 'Tinggi'], true)) {
            throw new RuntimeException('Level risiko AML tidak valid.');
        }

        if ($pep || $sanctions) {
            $riskLevel = 'Tinggi';
        }

        $customer->update([
            'kyc_pep' => $pep,
            'kyc_sanctions' => $sanctions,
            'kyc_risk_level' => $riskLevel,
            'aml_notes' => $data['notes'] ?? $customer->aml_notes,
            'aml_checked_at' => now(),
            'aml_checked_by' => $actorId,
        ]);

        $this->audit->log('customer.aml_screened', Customer::class, $customer->id, [
            'risk_level' => $riskLevel,
            'pep' => $pep,
            'sanctions' => $sanctions,
        ], $actorId);

        return $this->kycChecklist($channelUserId);
    }

    public function assertEligibleForCredit(int $channelUserId): void
    {
        $checklist = $this->kycChecklist($channelUserId);

        if ($checklist['blocked']) {
            throw new RuntimeException('Nasabah terindikasi PEP/sanksi dan memerlukan penanganan khusus.');
        }

        if (! $checklist['items']['identitas'] || ! $checklist['items']['domisili'] || ! $checklist['items']['dokumen']) {
            throw new RuntimeException('Verifikasi KYC belum lengkap.');
        }

        if (! $checklist['items']['skrining_aml']) {
            throw new RuntimeException('Skrining AML belum dilakukan.');
        }
    }

    private function assertActorCan(int $actorId, string $permission): void
    {
        $user = User::query()->find($actorId);

        if ($user === null || ! $user->can($permission)) {
            throw new RuntimeException('Aktor tidak memiliki kewenangan untuk aksi ini.');
        }
    }

    /**
     * @return array{module: string, name: string, status: string}
     */
    public function summary(): array
    {
        return [
            'module' => 'CIS',
            'name' => 'Customer Information System',
            'status' => 'active',
        ];
    }
}
