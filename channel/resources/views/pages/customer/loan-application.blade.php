<?php

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Models\OtpChallenge;
use App\Services\OtpService;
use Illuminate\Http\Client\ConnectionException;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Ajukan Kredit')] class extends Component
{
    public array $products = [];

    public array $requiredDocuments = [];

    public array $documents = [];

    public int $product_id = 1;

    public string $amount = '';

    public string $tenor_months = '12';

    public string $purpose = '';

    public array $simulation = [];

    public string $simulationError = '';

    public string $submitError = '';

    public bool $needsOtp = false;

    public string $otpChallengeId = '';

    public string $otpCode = '';

    public string $otpMaskedEmail = '';

    public string $otpExpiresAt = '';

    public int $step = 1;

    public bool $consent = false;

    public function mount(): void
    {
        $core = app(CoreGateway::class);
        $this->products = $core->getLoanProducts();
        $this->requiredDocuments = $core->requiredDocuments();
        $this->documents = $core->getCustomerDocuments(auth()->id());

        if ($this->products !== []) {
            $this->product_id = (int) $this->products[0]['id'];
        }
    }

    public function updatedProductId(): void
    {
        $this->resetOtpState();

        $options = $this->tenorOptions();

        if ($options !== [] && ! in_array((int) $this->tenor_months, $options, true)) {
            $this->tenor_months = (string) $options[0];
        }

        $this->refreshSimulation();
    }

    public function updatedAmount(): void
    {
        $this->resetOtpState();
        $this->refreshSimulation();
    }

    public function updatedTenorMonths(): void
    {
        $this->resetOtpState();
        $this->refreshSimulation();
    }

    public function updatedPurpose(): void
    {
        $this->resetOtpState();
    }

    public function updatedConsent(): void
    {
        $this->resetOtpState();
    }

    public function setAmount(int $amount): void
    {
        $this->resetOtpState();
        $this->amount = (string) $amount;
        $this->refreshSimulation();
    }

    public function setTenor(int $tenor): void
    {
        $this->resetOtpState();
        $this->tenor_months = (string) $tenor;
        $this->refreshSimulation();
    }

    public function nextStep(): void
    {
        if ($this->step === 1) {
            $this->validate($this->loanRules(), $this->validationMessages());
            $this->refreshSimulation();

            if ($this->simulation === []) {
                $this->addError('amount', $this->simulationError !== '' ? $this->simulationError : 'Simulasi angsuran belum dapat dihitung.');

                return;
            }

            $this->step = 2;
            $this->resetValidation();

            return;
        }

        if ($this->step === 2) {
            $this->validate(['purpose' => ['required', 'string', 'max:255']], $this->validationMessages());

            if ($this->missingDocuments() !== []) {
                $this->dispatch('toast', type: 'warning', description: 'Lengkapi dokumen wajib terlebih dahulu.');

                return;
            }

            $this->refreshSimulation();
            $this->step = 3;
            $this->resetValidation();
        }
    }

    public function previousStep(): void
    {
        $this->resetOtpState();
        $this->submitError = '';
        $this->resetValidation();
        $this->step = max(1, $this->step - 1);
    }

    public function simulate(): void
    {
        $this->validate($this->loanRules(), $this->validationMessages());
        $this->refreshSimulation();
    }

    public function submit()
    {
        $this->submitError = '';
        $this->resetValidation('otpCode');

        $payload = $this->validateApplicationForSubmit();

        if ($payload === null) {
            return null;
        }

        $this->needsOtp = true;
        $this->requestApplicationOtp($payload);

        return null;
    }

    public function resendOtp(): void
    {
        $this->submitError = '';
        $this->needsOtp = true;

        $payload = $this->validateApplicationForSubmit();

        if ($payload === null) {
            return;
        }

        $this->requestApplicationOtp($payload);
    }

    public function confirmAndSubmit()
    {
        $this->submitError = '';

        $payload = $this->validateApplicationForSubmit();

        if ($payload === null) {
            return null;
        }

        $this->validate([
            'otpCode' => ['required', 'digits:6'],
        ], $this->validationMessages());

        $challenge = $this->otpChallengeId === ''
            ? null
            : OtpChallenge::query()->find($this->otpChallengeId);
        $otp = app(OtpService::class);
        $user = auth()->user();

        if (
            $challenge === null
            || $challenge->purpose !== OtpService::PURPOSE_TRANSACTION
            || ! $otp->verify($challenge, $this->otpCode, $user, OtpService::PURPOSE_TRANSACTION, $payload)
        ) {
            $this->otpCode = '';
            $this->addError('otpCode', 'Kode OTP tidak valid atau sudah kedaluwarsa.');

            return null;
        }

        $this->resetOtpState();

        return $this->submitApplication();
    }

    public function cancelOtp(): void
    {
        $this->resetOtpState();
    }

    /**
     * @return array<int, string>
     */
    public function missingDocuments(): array
    {
        $uploaded = collect($this->documents)->pluck('type')->all();

        return array_values(array_diff($this->requiredDocuments, $uploaded));
    }

    public function documentsComplete(): bool
    {
        return $this->missingDocuments() === [];
    }

    public function documentsProgress(): int
    {
        $total = count($this->requiredDocuments);

        if ($total === 0) {
            return 100;
        }

        return (int) round((($total - count($this->missingDocuments())) / $total) * 100);
    }

    public function documentLabel(string $type): string
    {
        return match ($type) {
            'ktp' => 'KTP',
            'kk' => 'Kartu Keluarga',
            'slip_gaji' => 'Slip Gaji',
            default => ucwords(str_replace('_', ' ', $type)),
        };
    }

    /**
     * @return array<string, string>
     */
    public function uploadedDocuments(): array
    {
        $uploaded = [];

        foreach ($this->documents as $document) {
            $type = (string) ($document['type'] ?? '');

            if ($type !== '') {
                $uploaded[$type] = (string) ($document['name'] ?? '');
            }
        }

        return $uploaded;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function selectedProduct(): ?array
    {
        $product = collect($this->products)->firstWhere('id', $this->product_id);

        return is_array($product) ? $product : null;
    }

    /**
     * @return array<int, int>
     */
    public function amountPresets(): array
    {
        $product = $this->selectedProduct();
        $min = (int) ($product['min_amount'] ?? 0);
        $max = (int) ($product['max_amount'] ?? 0);

        return array_values(array_filter(
            [5_000_000, 10_000_000, 25_000_000, 50_000_000],
            fn (int $preset): bool => ($min === 0 || $preset >= $min) && ($max === 0 || $preset <= $max),
        ));
    }

    /**
     * @return array<int, int>
     */
    public function tenorOptions(): array
    {
        $product = $this->selectedProduct();
        $min = max(1, (int) ($product['min_tenor_months'] ?? 1));
        $max = max($min, (int) ($product['max_tenor_months'] ?? 60));

        $options = array_values(array_filter(
            [6, 12, 18, 24, 36, 48, 60],
            fn (int $tenor): bool => $tenor >= $min && $tenor <= $max,
        ));

        return $options === [] ? [$min] : $options;
    }

    /**
     * @return array<string, array<int, string>>
     */
    private function loanRules(): array
    {
        $product = $this->selectedProduct();
        $minAmount = max(1, (int) ($product['min_amount'] ?? 1));
        $maxAmount = (int) ($product['max_amount'] ?? 0);
        $minTenor = max(1, (int) ($product['min_tenor_months'] ?? 1));
        $maxTenor = (int) ($product['max_tenor_months'] ?? 0);

        $amountRules = ['required', 'numeric', 'min:'.$minAmount];

        if ($maxAmount > 0) {
            $amountRules[] = 'max:'.$maxAmount;
        }

        $tenorRules = ['required', 'integer', 'min:'.$minTenor];

        if ($maxTenor > 0) {
            $tenorRules[] = 'max:'.$maxTenor;
        }

        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'amount' => $amountRules,
            'tenor_months' => $tenorRules,
        ];
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'product_id.required' => 'Pilih produk kredit terlebih dahulu.',
            'amount.required' => 'Nominal pinjaman wajib diisi.',
            'amount.numeric' => 'Nominal pinjaman harus berupa angka.',
            'amount.min' => 'Nominal pinjaman di bawah batas minimum produk.',
            'amount.max' => 'Nominal pinjaman melebihi batas maksimum produk.',
            'tenor_months.required' => 'Tenor wajib diisi.',
            'tenor_months.integer' => 'Tenor harus berupa angka bulat.',
            'tenor_months.min' => 'Tenor di bawah batas minimum produk.',
            'tenor_months.max' => 'Tenor melebihi batas maksimum produk.',
            'purpose.required' => 'Tujuan pengajuan wajib diisi.',
            'purpose.max' => 'Tujuan pengajuan maksimal 255 karakter.',
            'otpCode.required' => 'Kode OTP wajib diisi.',
            'otpCode.digits' => 'Kode OTP harus 6 digit.',
            'consent.accepted' => 'Centang pernyataan persetujuan sebelum mengirim pengajuan.',
        ];
    }

    private function refreshSimulation(): void
    {
        $this->simulationError = '';

        $product = $this->selectedProduct();
        $amount = (float) $this->amount;
        $tenor = (int) $this->tenor_months;

        if ($product === null || $amount <= 0 || $tenor <= 0) {
            $this->simulation = [];

            return;
        }

        $minAmount = (int) ($product['min_amount'] ?? 0);
        $maxAmount = (int) ($product['max_amount'] ?? 0);
        $minTenor = max(1, (int) ($product['min_tenor_months'] ?? 1));
        $maxTenor = max($minTenor, (int) ($product['max_tenor_months'] ?? 60));

        $amountOutOfRange = ($minAmount > 0 && $amount < $minAmount) || ($maxAmount > 0 && $amount > $maxAmount);

        if ($amountOutOfRange || $tenor < $minTenor || $tenor > $maxTenor) {
            $this->simulation = [];
            $this->simulationError = 'Sesuaikan nominal dan tenor dengan ketentuan produk untuk melihat simulasi.';

            return;
        }

        try {
            $this->simulation = app(CoreGateway::class)->simulateInstallment(
                $this->product_id,
                $amount,
                $tenor,
            );
        } catch (CoreGatewayException|ConnectionException) {
            $this->simulation = [];
            $this->simulationError = 'Simulasi belum dapat dihitung saat ini. Silakan coba lagi nanti.';
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function validateApplicationForSubmit(): ?array
    {
        $rules = array_merge($this->loanRules(), [
            'purpose' => ['required', 'string', 'max:255'],
        ]);

        if ($this->step === 3) {
            $rules['consent'] = ['accepted'];
        }

        $this->validate($rules, $this->validationMessages());

        if ($this->missingDocuments() !== []) {
            $this->dispatch('toast', type: 'warning', description: 'Lengkapi dokumen wajib terlebih dahulu.');

            return null;
        }

        return $this->applicationPayload();
    }

    /**
     * @return array<string, mixed>
     */
    private function applicationPayload(): array
    {
        return [
            'product_id' => $this->product_id,
            'amount' => (float) $this->amount,
            'tenor_months' => (int) $this->tenor_months,
            'purpose' => $this->purpose,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function requestApplicationOtp(array $payload): void
    {
        $otp = app(OtpService::class);
        $user = auth()->user();
        $payloadHash = $otp->payloadHash($payload);
        $wait = $otp->cooldownRemaining($user, OtpService::PURPOSE_TRANSACTION, $payloadHash);

        if ($wait > 0) {
            $this->addError('otpCode', 'Tunggu '.$wait.' detik sebelum mengirim ulang kode.');

            return;
        }

        try {
            $challenge = $otp->issue($user, OtpService::PURPOSE_TRANSACTION, $payload);
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('otpCode', 'Gagal mengirim kode OTP. Silakan coba lagi.');

            return;
        }

        $described = $otp->describe($challenge);
        $this->otpChallengeId = (string) $described['challenge_id'];
        $this->otpMaskedEmail = (string) $described['masked_email'];
        $this->otpExpiresAt = $challenge->expires_at->toISOString();
        $this->otpCode = '';
        $this->resetValidation('otpCode');
        $this->dispatch('toast', type: 'success', description: 'Kode OTP telah dikirim ke email Anda.');
    }

    private function resetOtpState(): void
    {
        $this->needsOtp = false;
        $this->otpChallengeId = '';
        $this->otpCode = '';
        $this->otpMaskedEmail = '';
        $this->otpExpiresAt = '';
        $this->resetValidation('otpCode');
    }

    private function submitApplication()
    {
        try {
            app(CoreGateway::class)->storeCustomerLoan(auth()->id(), $this->applicationPayload());
        } catch (CoreGatewayException $exception) {
            $this->handleSubmitFailure($exception);

            return null;
        } catch (ConnectionException) {
            $this->failSubmission('Core banking tidak dapat dihubungi. Silakan coba lagi nanti.');

            return null;
        }

        $this->dispatch('toast', type: 'success', description: 'Pengajuan kredit berhasil dibuat.');

        return redirect()->route('customer.loans');
    }

    private function handleSubmitFailure(CoreGatewayException $exception): void
    {
        $payload = $exception->payload;
        $fieldErrors = data_get($payload, 'errors');
        $hasFieldError = false;

        if (is_array($fieldErrors)) {
            foreach (['product_id', 'amount', 'tenor_months', 'purpose'] as $field) {
                $message = data_get($fieldErrors, $field.'.0');

                if (is_string($message) && $message !== '') {
                    $this->addError($field, $message);
                    $hasFieldError = true;
                }
            }
        }

        $message = data_get($payload, 'message');
        $message = is_string($message) && trim($message) !== ''
            ? trim($message)
            : 'Pengajuan kredit gagal dikirim. Silakan coba lagi.';

        if (! $hasFieldError) {
            $lowerMessage = strtolower($message);

            if (
                str_contains($lowerMessage, 'kyc')
                || str_contains($lowerMessage, 'skrining aml')
                || str_contains($lowerMessage, 'pep')
                || str_contains($lowerMessage, 'sanksi')
            ) {
                $message .= ' Hubungi petugas bank untuk menyelesaikan verifikasi sebelum mengajukan kredit.';
            }
        }

        $this->failSubmission($message);
    }

    private function failSubmission(string $message): void
    {
        $this->submitError = $message;
        $this->dispatch('toast', type: 'error', description: $message);
    }
}; ?>

@php
    $selectedProduct = $this->selectedProduct();
    $productName = $selectedProduct['name'] ?? __('Produk Kredit');
    $rate = rtrim(rtrim(number_format((float) ($selectedProduct['interest_rate'] ?? 0), 2, ',', '.'), '0'), ',');
    $steps = [
        1 => __('Data Pinjaman'),
        2 => __('Tujuan & Dokumen'),
        3 => __('Tinjau & Kirim'),
    ];
    $uploadedDocuments = $this->uploadedDocuments();
    $missingDocuments = $this->missingDocuments();
    $documentsProgress = $this->documentsProgress();
@endphp

<section class="space-y-6">
    <div>
        <p class="portal-label">{{ __('Pengajuan Kredit') }}</p>
        <h1 class="portal-section-title mt-1">{{ __('Ajukan Kredit') }}</h1>
        <p class="mt-1 text-sm text-muted-foreground">{{ __('Ikuti tiga langkah singkat untuk mengirim pengajuan kredit Anda.') }}</p>
    </div>

    <ol class="grid gap-2 sm:grid-cols-3" aria-label="{{ __('Tahap pengajuan') }}">
        @foreach ($steps as $index => $label)
            @php
                $state = $step === $index ? 'active' : ($step > $index ? 'done' : 'upcoming');
            @endphp
            <li
                wire:key="loan-step-{{ $index }}"
                @if ($step === $index) aria-current="step" @endif
                @class([
                    'flex items-center gap-2.5 rounded-2xl border-[1.5px] px-3.5 py-3',
                    'border-foreground bg-brand-lime text-foreground shadow-sm' => $state === 'active',
                    'border-foreground/20 bg-card text-foreground' => $state === 'done',
                    'border-dashed border-foreground/20 bg-muted/40 text-muted-foreground' => $state === 'upcoming',
                ])
            >
                <span @class([
                    'flex size-7 shrink-0 items-center justify-center rounded-full border-[1.5px] text-xs font-extrabold',
                    'border-foreground bg-card text-foreground' => $state !== 'upcoming',
                    'border-foreground/25 text-muted-foreground' => $state === 'upcoming',
                ])>
                    @if ($state === 'done')
                        <x-lucide-check class="size-3.5" />
                    @else
                        {{ $index }}
                    @endif
                </span>
                <span class="min-w-0 truncate text-xs font-bold sm:text-sm">{{ $label }}</span>
            </li>
        @endforeach
    </ol>

    <div class="grid gap-5 lg:grid-cols-5">
        <x-ui.card class="p-5 sm:p-6 lg:col-span-3">
            @if ($step === 1)
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-lime text-foreground">
                        <x-lucide-file-text class="size-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold">{{ __('Data Pinjaman') }}</h2>
                        <p class="mt-0.5 text-xs font-medium text-muted-foreground">{{ __('Pilih produk, nominal, dan tenor yang Anda butuhkan.') }}</p>
                    </div>
                </div>

                <form wire:submit="nextStep" class="mt-5 space-y-5">
                    <x-ui.field>
                        <x-ui.field-label for="product_id">{{ __('Produk Kredit') }}</x-ui.field-label>
                        <x-ui.select native id="product_id" wire:model.live="product_id">
                            @foreach ($products as $product)
                                <option wire:key="loan-product-{{ $product['id'] }}" value="{{ $product['id'] }}">{{ $product['name'] }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.field-error :messages="$errors->get('product_id')" />
                    </x-ui.field>

                    <x-ui.field>
                        <x-ui.field-label for="amount">{{ __('Nominal Pinjaman') }}</x-ui.field-label>
                        <x-ui.input
                            id="amount"
                            wire:model.live.debounce.400ms="amount"
                            type="number"
                            min="1"
                            placeholder="10000000"
                            class="[appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                        >
                            <x-slot:leading><span class="text-xs font-bold">Rp</span></x-slot:leading>
                        </x-ui.input>
                        <x-ui.field-error :messages="$errors->get('amount')" />
                        @if ($this->amountPresets() !== [])
                            <div class="flex flex-wrap gap-1.5 pt-1" aria-label="{{ __('Pilih nominal cepat') }}">
                                @foreach ($this->amountPresets() as $preset)
                                    @php
                                        $activePreset = (int) $amount === $preset;
                                    @endphp
                                    <button
                                        type="button"
                                        wire:key="loan-amount-{{ $preset }}"
                                        wire:click="setAmount({{ $preset }})"
                                        aria-pressed="{{ $activePreset ? 'true' : 'false' }}"
                                        @class([
                                            'inline-flex h-8 items-center rounded-full border-[1.5px] px-3 text-xs font-bold transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                            'border-foreground bg-brand-lime text-foreground shadow-sm' => $activePreset,
                                            'border-foreground/20 bg-muted/60 text-foreground hover:border-foreground' => ! $activePreset,
                                        ])
                                    >
                                        Rp {{ number_format($preset / 1_000_000, 0) }} jt
                                    </button>
                                @endforeach
                            </div>
                        @endif
                    </x-ui.field>

                    <x-ui.field>
                        <x-ui.field-label for="tenor_months">{{ __('Tenor') }}</x-ui.field-label>
                        <div class="flex flex-wrap gap-1.5" aria-label="{{ __('Pilih tenor') }}">
                            @foreach ($this->tenorOptions() as $tenor)
                                @php
                                    $activeTenor = (int) $tenor_months === $tenor;
                                @endphp
                                <button
                                    type="button"
                                    wire:key="loan-tenor-{{ $tenor }}"
                                    wire:click="setTenor({{ $tenor }})"
                                    aria-pressed="{{ $activeTenor ? 'true' : 'false' }}"
                                    @class([
                                        'inline-flex h-9 items-center rounded-full border-[1.5px] px-3.5 text-xs font-bold transition-colors outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50',
                                        'border-foreground bg-brand-lime text-foreground shadow-sm' => $activeTenor,
                                        'border-foreground/20 bg-muted/60 text-foreground hover:border-foreground' => ! $activeTenor,
                                    ])
                                >
                                    {{ $tenor }} {{ __('bulan') }}
                                </button>
                            @endforeach
                        </div>
                        <x-ui.field-error :messages="$errors->get('tenor_months')" />
                    </x-ui.field>

                    <div class="flex items-center justify-end border-t-[1.5px] border-dashed border-border pt-4">
                        <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="nextStep">
                            {{ __('Lanjut') }}
                            <x-lucide-arrow-right class="size-4" />
                        </x-ui.button>
                    </div>
                </form>
            @elseif ($step === 2)
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-sky text-foreground">
                        <x-lucide-list-checks class="size-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold">{{ __('Tujuan & Dokumen') }}</h2>
                        <p class="mt-0.5 text-xs font-medium text-muted-foreground">{{ __('Jelaskan tujuan pengajuan dan pastikan dokumen wajib sudah lengkap.') }}</p>
                    </div>
                </div>

                <form wire:submit="nextStep" class="mt-5 space-y-5">
                    <x-ui.field>
                        <x-ui.field-label for="purpose">{{ __('Tujuan Pengajuan') }}</x-ui.field-label>
                        <x-ui.input id="purpose" wire:model="purpose" type="text" maxlength="255" required placeholder="Contoh: Modal usaha, renovasi rumah" />
                        <x-ui.field-error :messages="$errors->get('purpose')" />
                    </x-ui.field>

                    <div class="space-y-3">
                        <div class="flex items-end justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-extrabold">{{ __('Dokumen Wajib') }}</h3>
                                <p class="mt-0.5 text-xs font-medium text-muted-foreground">
                                    {{ __(':done dari :total dokumen lengkap', ['done' => count($requiredDocuments) - count($missingDocuments), 'total' => count($requiredDocuments)]) }}
                                </p>
                            </div>
                            <x-ui.button href="{{ route('customer.documents') }}" variant="outline" size="sm" wire:navigate>
                                <x-lucide-upload class="size-4" />
                                {{ __('Kelola Dokumen') }}
                            </x-ui.button>
                        </div>

                        <div class="h-2 w-full overflow-hidden rounded-full border border-foreground/15 bg-muted">
                            <div class="h-full rounded-full bg-brand-lime" style="width: {{ $documentsProgress }}%"></div>
                        </div>

                        <ul class="space-y-2">
                            @forelse ($requiredDocuments as $requiredDocument)
                                @php
                                    $isUploaded = array_key_exists($requiredDocument, $uploadedDocuments);
                                    $fileName = $uploadedDocuments[$requiredDocument] ?? null;
                                @endphp
                                <li
                                    wire:key="loan-document-{{ $requiredDocument }}"
                                    class="flex items-center gap-3 rounded-2xl border-[1.5px] border-foreground/15 bg-muted/50 px-3.5 py-3"
                                >
                                    <span @class([
                                        'flex size-8 shrink-0 items-center justify-center rounded-full border-[1.5px] border-foreground',
                                        'bg-brand-lime text-foreground' => $isUploaded,
                                        'bg-card text-muted-foreground' => ! $isUploaded,
                                    ])>
                                        @if ($isUploaded)
                                            <x-lucide-check class="size-4" />
                                        @else
                                            <x-lucide-minus class="size-4" />
                                        @endif
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-bold">{{ $this->documentLabel($requiredDocument) }}</p>
                                        <p class="mt-0.5 truncate text-xs font-medium text-muted-foreground">
                                            {{ $isUploaded ? ($fileName ?: __('Sudah diunggah')) : __('Belum diunggah') }}
                                        </p>
                                    </div>
                                    <x-ui.badge :tone="$isUploaded ? 'success' : 'warning'" size="sm">
                                        {{ $isUploaded ? __('Lengkap') : __('Kurang') }}
                                    </x-ui.badge>
                                </li>
                            @empty
                                <li class="rounded-2xl border-[1.5px] border-dashed border-foreground/25 bg-muted/40 p-4 text-xs font-medium text-muted-foreground">
                                    {{ __('Tidak ada dokumen wajib untuk produk ini.') }}
                                </li>
                            @endforelse
                        </ul>

                        @if ($missingDocuments !== [])
                            <x-ui.alert tone="warning">
                                <x-lucide-circle-alert />
                                <x-ui.alert-description>
                                    <p class="font-bold">{{ __('Dokumen wajib belum lengkap') }}</p>
                                    <p class="mt-1">{{ __('Kurang: :docs', ['docs' => implode(', ', array_map(fn (string $type) => $this->documentLabel($type), $missingDocuments))]) }}</p>
                                </x-ui.alert-description>
                            </x-ui.alert>
                        @else
                            <x-ui.alert tone="success">
                                <x-lucide-shield-check />
                                <x-ui.alert-description>
                                    <p class="font-bold">{{ __('Dokumen lengkap') }}</p>
                                    <p class="mt-1">{{ __('Semua dokumen wajib sudah tersedia. Anda dapat melanjutkan ke tinjauan.') }}</p>
                                </x-ui.alert-description>
                            </x-ui.alert>
                        @endif
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t-[1.5px] border-dashed border-border pt-4">
                        <x-ui.button type="button" variant="ghost" wire:click="previousStep">
                            <x-lucide-arrow-left class="size-4" />
                            {{ __('Kembali') }}
                        </x-ui.button>
                        <x-ui.button type="submit" :disabled="$missingDocuments !== []" wire:loading.attr="disabled" wire:target="nextStep">
                            {{ __('Lanjut ke Tinjauan') }}
                            <x-lucide-arrow-right class="size-4" />
                        </x-ui.button>
                    </div>
                </form>
            @else
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-pink text-foreground">
                        <x-lucide-clipboard-check class="size-5" />
                    </span>
                    <div>
                        <h2 class="text-base font-extrabold">{{ __('Tinjau Pengajuan') }}</h2>
                        <p class="mt-0.5 text-xs font-medium text-muted-foreground">{{ __('Periksa kembali data sebelum mengonfirmasi dengan kode OTP.') }}</p>
                    </div>
                </div>

                <form wire:submit="submit" class="mt-5 space-y-5">
                    @if ($submitError !== '')
                        <x-ui.alert tone="danger">
                            <x-lucide-circle-alert />
                            <x-ui.alert-description>
                                <p class="font-bold">{{ __('Pengajuan belum dapat dikirim') }}</p>
                                <p class="mt-1">{{ $submitError }}</p>
                            </x-ui.alert-description>
                        </x-ui.alert>
                    @endif

                    <dl class="grid gap-3 sm:grid-cols-2">
                        <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/50 px-4 py-3">
                            <dt class="portal-label">{{ __('Produk Kredit') }}</dt>
                            <dd class="mt-1.5 text-sm font-bold">{{ $productName }}</dd>
                        </div>
                        <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/50 px-4 py-3">
                            <dt class="portal-label">{{ __('Nominal Pinjaman') }}</dt>
                            <dd class="mt-1.5 text-sm font-bold">Rp {{ number_format((float) $amount) }}</dd>
                        </div>
                        <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/50 px-4 py-3">
                            <dt class="portal-label">{{ __('Tenor') }}</dt>
                            <dd class="mt-1.5 text-sm font-bold">{{ __(':tenor bulan', ['tenor' => $tenor_months]) }}</dd>
                        </div>
                        <div class="rounded-2xl border-[1.5px] border-foreground/15 bg-muted/50 px-4 py-3">
                            <dt class="portal-label">{{ __('Tujuan Pengajuan') }}</dt>
                            <dd class="mt-1.5 text-sm font-bold">{{ $purpose }}</dd>
                        </div>
                        <div class="rounded-2xl border-[1.5px] border-foreground bg-brand-lime px-4 py-4 text-foreground shadow-sm sm:col-span-2">
                            <dt class="portal-label text-foreground/60">{{ __('Estimasi angsuran per bulan') }}</dt>
                            <dd class="mt-1.5 text-3xl font-extrabold tracking-tight">
                                @if ($simulation !== [])
                                    Rp {{ number_format((float) $simulation['monthly_installment']) }}
                                @else
                                    -
                                @endif
                            </dd>
                            @if ($simulation !== [])
                                <p class="mt-1 text-xs font-semibold text-foreground/70">
                                    {{ __('Total bunga') }} Rp {{ number_format((float) $simulation['total_interest']) }}
                                    · {{ __('Total pembayaran') }} Rp {{ number_format((float) $simulation['total_payment']) }}
                                </p>
                            @endif
                        </div>
                    </dl>

                    @if ($missingDocuments !== [])
                        <x-ui.alert tone="warning">
                            <x-lucide-circle-alert />
                            <x-ui.alert-description>
                                <p class="font-bold">{{ __('Dokumen wajib belum lengkap') }}</p>
                                <p class="mt-1">{{ __('Unggah dokumen yang kurang sebelum mengirim pengajuan.') }}</p>
                            </x-ui.alert-description>
                        </x-ui.alert>
                    @endif

                    <div class="space-y-2">
                        <label for="consent" class="flex cursor-pointer items-start gap-3 rounded-2xl border-[1.5px] border-foreground/20 bg-muted/50 p-4 transition-colors hover:border-foreground/40">
                            <x-ui.checkbox native id="consent" wire:model="consent" />
                            <span class="text-xs font-medium leading-5 text-muted-foreground">
                                <span class="block font-bold text-foreground">{{ __('Pernyataan persetujuan') }}</span>
                                {{ __('Saya menyatakan data yang saya isi benar dan menyetujui pemrosesan data pribadi saya untuk proses pengajuan kredit.') }}
                            </span>
                        </label>
                        <x-ui.field-error :messages="$errors->get('consent')" />
                    </div>

                    <div class="flex flex-wrap items-center justify-between gap-2 border-t-[1.5px] border-dashed border-border pt-4">
                        <x-ui.button type="button" variant="ghost" wire:click="previousStep">
                            <x-lucide-arrow-left class="size-4" />
                            {{ __('Kembali') }}
                        </x-ui.button>
                        <x-ui.button type="submit" :disabled="$missingDocuments !== []" wire:loading.attr="disabled" wire:target="submit">
                            <x-lucide-lock class="size-4" />
                            {{ __('Kirim Pengajuan') }}
                        </x-ui.button>
                    </div>
                </form>
            @endif
        </x-ui.card>

        <div class="space-y-5 lg:sticky lg:top-24 lg:col-span-2 lg:self-start">
            <x-ui.card class="p-5 sm:p-6">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-pink text-foreground">
                            <x-lucide-calculator class="size-5" />
                        </span>
                        <div>
                            <h3 class="text-base font-extrabold">{{ __('Simulasi Angsuran') }}</h3>
                            <p class="mt-0.5 text-xs font-medium text-muted-foreground">{{ __('Estimasi sebelum pengajuan') }}</p>
                        </div>
                    </div>
                    <span wire:loading.delay class="shrink-0 rounded-full border-[1.5px] border-foreground bg-brand-sky px-2.5 py-1 text-[11px] font-bold">
                        {{ __('Menghitung…') }}
                    </span>
                </div>

                <div wire:loading.class="opacity-60" class="transition-opacity">
                    @if ($simulation !== [])
                        <div class="mt-4 rounded-2xl border-[1.5px] border-foreground bg-brand-lime p-4 text-foreground shadow-sm">
                            <p class="portal-label text-foreground/60">{{ __('Angsuran per bulan') }}</p>
                            <p class="mt-1 text-3xl font-extrabold tracking-tight">
                                Rp {{ number_format((float) $simulation['monthly_installment']) }}
                            </p>
                            <p class="mt-1 text-xs font-semibold text-foreground/70">
                                {{ __('Selama :tenor bulan', ['tenor' => $simulation['tenor_months'] ?? $tenor_months]) }}
                                · {{ __('Bunga :rate%/bulan', ['rate' => $rate]) }}
                            </p>
                        </div>

                        <dl class="mt-4 space-y-2.5 text-sm">
                            <div class="flex items-center justify-between gap-3 rounded-xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                                <dt class="text-muted-foreground">{{ __('Total bunga') }}</dt>
                                <dd class="font-bold">Rp {{ number_format((float) $simulation['total_interest']) }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 rounded-xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                                <dt class="text-muted-foreground">{{ __('Total pembayaran') }}</dt>
                                <dd class="font-bold">Rp {{ number_format((float) $simulation['total_payment']) }}</dd>
                            </div>
                        </dl>
                    @elseif ($simulationError !== '')
                        <p role="status" class="mt-4 rounded-2xl border-[1.5px] border-dashed border-foreground/25 bg-muted/50 px-4 py-3 text-xs font-medium text-muted-foreground">
                            {{ $simulationError }}
                        </p>
                    @else
                        <div class="mt-4">
                            <x-ui.empty class="p-5">
                                <x-ui.empty-header>
                                    <x-ui.empty-title>{{ __('Belum ada simulasi') }}</x-ui.empty-title>
                                    <x-ui.empty-description>{{ __('Isi nominal dan tenor untuk melihat estimasi angsuran.') }}</x-ui.empty-description>
                                </x-ui.empty-header>
                            </x-ui.empty>
                        </div>
                    @endif
                </div>
            </x-ui.card>

            <x-ui.card class="p-5 sm:p-6">
                <div class="flex items-center gap-3">
                    <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-sky text-foreground">
                        <x-lucide-file-text class="size-5" />
                    </span>
                    <div>
                        <h3 class="text-base font-extrabold">{{ __('Kelengkapan Dokumen') }}</h3>
                        <p class="mt-0.5 text-xs font-medium text-muted-foreground">
                            {{ __(':done dari :total dokumen wajib', ['done' => count($requiredDocuments) - count($missingDocuments), 'total' => count($requiredDocuments)]) }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 h-2 w-full overflow-hidden rounded-full border border-foreground/15 bg-muted">
                    <div class="h-full rounded-full bg-brand-lime" style="width: {{ $documentsProgress }}%"></div>
                </div>

                @if ($missingDocuments !== [])
                    <x-ui.alert tone="warning" class="mt-4">
                        <x-lucide-circle-alert />
                        <x-ui.alert-description>
                            <p class="font-bold">{{ __('Dokumen wajib belum lengkap') }}</p>
                            <p class="mt-1">{{ __('Kurang: :docs', ['docs' => implode(', ', array_map(fn (string $type) => $this->documentLabel($type), $missingDocuments))]) }}</p>
                        </x-ui.alert-description>
                    </x-ui.alert>
                @else
                    <x-ui.alert tone="success" class="mt-4">
                        <x-lucide-shield-check />
                        <x-ui.alert-description>
                            <p class="font-bold">{{ __('Dokumen lengkap') }}</p>
                            <p class="mt-1">{{ __('Semua dokumen wajib sudah tersedia.') }}</p>
                        </x-ui.alert-description>
                    </x-ui.alert>
                @endif

                <x-ui.button href="{{ route('customer.documents') }}" variant="outline" size="sm" class="mt-4 w-full" wire:navigate>
                    <x-lucide-file-check class="size-4" />
                    {{ __('Kelola Dokumen') }}
                </x-ui.button>
            </x-ui.card>
        </div>
    </div>

    @if ($needsOtp)
        <div
            x-data
            x-on:keydown.escape.window="$wire.cancelOtp()"
            class="fixed inset-0 z-[150] flex items-center justify-center p-4"
            role="dialog"
            aria-modal="true"
            aria-labelledby="otp-dialog-title"
        >
            <div class="absolute inset-0 bg-foreground/60 backdrop-blur-sm" wire:click="cancelOtp" aria-hidden="true"></div>

            <x-ui.card class="relative w-full max-w-sm p-6 shadow-xl">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-lime text-foreground">
                            <x-lucide-mail class="size-5" />
                        </span>
                        <div>
                            <h2 id="otp-dialog-title" class="text-lg font-extrabold">{{ __('Konfirmasi OTP') }}</h2>
                            <p class="mt-1 text-sm text-muted-foreground">{{ __('Masukkan kode OTP untuk mengirim pengajuan.') }}</p>
                        </div>
                    </div>
                    <button
                        type="button"
                        wire:click="cancelOtp"
                        aria-label="{{ __('Tutup') }}"
                        class="inline-flex size-8 shrink-0 items-center justify-center rounded-full border-[1.5px] border-transparent text-muted-foreground transition-colors outline-none hover:border-foreground hover:bg-muted hover:text-foreground focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    >
                        <x-lucide-x class="size-4" />
                    </button>
                </div>

                @if ($otpChallengeId === '')
                    <form wire:submit="resendOtp" class="mt-5 space-y-4">
                        <x-ui.field>
                            <x-ui.field-description>{{ __('Kode OTP belum terkirim. Silakan coba kirim ulang.') }}</x-ui.field-description>
                            <x-ui.field-error :messages="$errors->get('otpCode')" />
                        </x-ui.field>

                        <div class="flex gap-2">
                            <x-ui.button type="button" variant="ghost" class="flex-1" wire:click="cancelOtp">
                                {{ __('Batal') }}
                            </x-ui.button>
                            <x-ui.button type="submit" class="flex-1" wire:loading.attr="disabled" wire:target="resendOtp">
                                {{ __('Kirim Kode OTP') }}
                            </x-ui.button>
                        </div>
                    </form>
                @else
                    <div class="mt-5 rounded-2xl border-[1.5px] border-foreground/15 bg-muted/50 px-4 py-3 text-xs font-medium leading-5 text-muted-foreground">
                        <div class="flex items-start gap-2">
                            <x-lucide-mail class="mt-0.5 size-4 shrink-0 text-foreground" />
                            <span>{{ __('Kode OTP telah dikirim ke :email.', ['email' => $otpMaskedEmail]) }}</span>
                        </div>
                        <p class="mt-1 pl-6">
                            {{ __('Kode berlaku sampai :time dan hanya dapat digunakan satu kali.', ['time' => \Illuminate\Support\Carbon::parse($otpExpiresAt)->format('H:i')]) }}
                        </p>
                    </div>

                    <form wire:submit="confirmAndSubmit" class="mt-4 space-y-4">
                        <x-ui.field>
                            <x-ui.field-label for="loan_otp_code">{{ __('Kode OTP') }}</x-ui.field-label>
                            <x-ui.input
                                id="loan_otp_code"
                                wire:model="otpCode"
                                type="text"
                                inputmode="numeric"
                                autocomplete="one-time-code"
                                maxlength="6"
                                required
                                autofocus
                                placeholder="••••••"
                                class="text-center text-lg font-extrabold tracking-[0.4em]"
                                :aria-invalid="$errors->has('otpCode') ? 'true' : null"
                            />
                            <x-ui.field-error :messages="$errors->get('otpCode')" />
                            <x-ui.field-description>{{ __('Kode OTP hanya dipakai untuk mengonfirmasi pengajuan ini.') }}</x-ui.field-description>
                        </x-ui.field>

                        <div class="flex justify-end">
                            <button
                                type="button"
                                wire:click="resendOtp"
                                wire:loading.attr="disabled"
                                wire:target="resendOtp"
                                class="inline-flex items-center rounded-full px-2 py-1 text-xs font-bold text-muted-foreground underline-offset-4 transition-colors outline-none hover:text-foreground hover:underline focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-50"
                            >
                                {{ __('Kirim ulang kode OTP') }}
                            </button>
                        </div>

                        <div class="flex gap-2">
                            <x-ui.button type="button" variant="ghost" class="flex-1" wire:click="cancelOtp">
                                {{ __('Batal') }}
                            </x-ui.button>
                            <x-ui.button type="submit" class="flex-1" wire:loading.attr="disabled" wire:target="confirmAndSubmit">
                                {{ __('Verifikasi & Kirim') }}
                            </x-ui.button>
                        </div>
                    </form>
                @endif
            </x-ui.card>
        </div>
    @endif
</section>
