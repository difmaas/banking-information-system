<?php

use App\Actions\EnsureCoreCustomer;
use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use App\Support\ProfileRules;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Profil Saya')] class extends Component
{
    public array $profile = [];

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $address = '';

    public string $occupation = '';

    public string $work_duration = '';

    public string $monthly_income = '';

    public string $monthly_expense = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->profile = app(CoreGateway::class)->getCustomerProfile($user->id);
        $this->name = (string) ($this->profile['name'] ?? $user->name);
        $this->email = (string) ($this->profile['email'] ?? $user->email);
        $this->phone = (string) ($this->profile['phone'] ?? $user->phone ?? '');
        $this->address = (string) ($this->profile['address'] ?? '');
        $this->occupation = (string) ($this->profile['occupation'] ?? '');
        $this->work_duration = (string) ($this->profile['work_duration'] ?? '');
        $this->monthly_income = (string) ($this->profile['monthly_income'] ?? '');
        $this->monthly_expense = (string) ($this->profile['monthly_expense'] ?? '');
    }

    public function updateProfile(): void
    {
        $user = Auth::user();

        if (config('fortify.lowercase_usernames')) {
            $this->email = Str::lower($this->email);
        }

        $validated = $this->validate(ProfileRules::rules($user->id));

        try {
            app(EnsureCoreCustomer::class)->handle($user);

            $this->profile = app(CoreGateway::class)->updateCustomerProfile($user->id, $validated);
        } catch (CoreGatewayException $exception) {
            $this->addCoreErrors($exception);

            return;
        } catch (ConnectionException) {
            $this->addError('email', __('Core banking tidak dapat dihubungi. Coba lagi.'));

            return;
        }

        $user->fill([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
        ]);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        $this->work_duration = (string) ($this->profile['work_duration'] ?? $validated['work_duration']);
        $this->monthly_income = (string) ($this->profile['monthly_income'] ?? $validated['monthly_income']);
        $this->monthly_expense = (string) ($this->profile['monthly_expense'] ?? $validated['monthly_expense']);

        $this->dispatch('toast', type: 'success', description: __('Profil diperbarui.'));
    }

    private function addCoreErrors(CoreGatewayException $exception): void
    {
        $fieldErrors = data_get($exception->payload, 'errors');
        $hasFieldError = false;

        if (is_array($fieldErrors)) {
            foreach (['name', 'email', 'phone', 'address', 'occupation', 'work_duration', 'monthly_income', 'monthly_expense'] as $field) {
                $message = data_get($fieldErrors, $field.'.0');

                if (is_string($message) && $message !== '') {
                    $this->addError($field, $message);
                    $hasFieldError = true;
                }
            }
        }

        if (! $hasFieldError) {
            $this->addError('email', (string) (data_get($exception->payload, 'message') ?? $exception->getMessage()));
        }
    }
}; ?>

<section class="w-full">
    @include('partials.settings-heading')

    <x-pages::settings.layout :framed="false">
        <div class="space-y-6">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <x-ui.avatar class="size-14 text-base shadow-sm">
                        <x-ui.avatar-fallback>{{ auth()->user()->initials() }}</x-ui.avatar-fallback>
                    </x-ui.avatar>

                    <div class="min-w-0">
                        <p class="portal-label">{{ __('Profil nasabah') }}</p>
                        <h1 class="mt-0.5 truncate text-2xl font-extrabold tracking-tight">{{ $profile['name'] ?? auth()->user()->name }}</h1>
                        <p class="mt-0.5 truncate text-sm text-muted-foreground">{{ $profile['email'] ?? auth()->user()->email }}</p>
                    </div>
                </div>

                <x-ui.badge tone="success" size="sm" class="w-fit">{{ __('Akun aktif') }}</x-ui.badge>
            </div>

            <div class="grid gap-6 lg:grid-cols-5">
                <div class="space-y-6 lg:col-span-2">
                    <x-ui.card class="p-5 sm:p-6">
                        <div class="flex items-center gap-3">
                            <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-pink text-foreground">
                                <x-lucide-shield-check class="size-5" />
                            </span>
                            <div>
                                <h2 class="text-base font-extrabold">{{ __('Identitas') }}</h2>
                                <p class="mt-0.5 text-xs font-medium text-muted-foreground">{{ __('Data terverifikasi core banking') }}</p>
                            </div>
                        </div>

                        <dl class="mt-4 space-y-3 text-sm">
                            <div class="rounded-xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                                <dt class="portal-label">{{ __('NIK') }}</dt>
                                <dd class="mt-1 font-mono font-bold tracking-wide">{{ auth()->user()->maskedNik() }}</dd>
                            </div>
                            <div class="rounded-xl border-[1.5px] border-foreground/15 bg-muted/60 px-4 py-3">
                                <dt class="portal-label">{{ __('Kolektibilitas') }}</dt>
                                <dd class="mt-1.5">
                                    <x-ui.badge :tone="($profile['collectibility'] ?? '') === 'Lancar' ? 'success' : 'warning'" size="sm">
                                        {{ $profile['collectibility'] ?? '-' }}
                                    </x-ui.badge>
                                </dd>
                            </div>
                        </dl>

                        <p class="mt-4 rounded-xl border-[1.5px] border-foreground/15 bg-muted/60 p-3 text-xs font-medium leading-5 text-muted-foreground">
                            {{ __('NIK dan kolektibilitas dikelola oleh core banking dan diverifikasi saat pengajuan kredit.') }}
                        </p>
                    </x-ui.card>
                </div>

                <x-ui.card class="p-5 sm:p-7 lg:col-span-3">
                    <div class="flex items-center gap-3">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-2xl border-[1.5px] border-foreground bg-brand-blue text-white">
                            <x-lucide-user-round class="size-5" />
                        </span>
                        <div>
                            <h2 class="text-base font-extrabold">{{ __('Data diri & kontak') }}</h2>
                            <p class="mt-0.5 text-sm text-muted-foreground">{{ __('Perubahan nama dan email disinkronkan ke data nasabah.') }}</p>
                        </div>
                    </div>

                    <form wire:submit="updateProfile" class="mt-5 grid gap-4 sm:grid-cols-2">
                        <x-ui.field>
                            <x-ui.field-label for="name">{{ __('Nama Lengkap') }}</x-ui.field-label>
                            <x-ui.input id="name" wire:model="name" type="text" required autocomplete="name" placeholder="Sesuai KTP" />
                            <x-ui.field-error :messages="$errors->get('name')" />
                        </x-ui.field>

                        <x-ui.field>
                            <x-ui.field-label for="email">{{ __('Email') }}</x-ui.field-label>
                            <x-ui.input id="email" wire:model="email" type="email" required autocomplete="email" placeholder="nama@email.com" />
                            <x-ui.field-error :messages="$errors->get('email')" />
                        </x-ui.field>

                        <x-ui.field>
                            <x-ui.field-label for="phone">{{ __('Nomor Telepon') }}</x-ui.field-label>
                            <x-ui.input id="phone" wire:model="phone" type="tel" required autocomplete="tel" placeholder="08xxxxxxxxxx" />
                            <x-ui.field-error :messages="$errors->get('phone')" />
                        </x-ui.field>

                        <x-ui.field>
                            <x-ui.field-label for="occupation">{{ __('Pekerjaan') }}</x-ui.field-label>
                            <x-ui.input id="occupation" wire:model="occupation" type="text" required autocomplete="organization-title" placeholder="Contoh: Karyawan swasta" />
                            <x-ui.field-error :messages="$errors->get('occupation')" />
                        </x-ui.field>

                        <x-ui.field>
                            <x-ui.field-label for="work_duration">{{ __('Lama Bekerja (tahun)') }}</x-ui.field-label>
                            <x-ui.input id="work_duration" wire:model="work_duration" type="number" min="0" max="80" required placeholder="0" />
                            <x-ui.field-error :messages="$errors->get('work_duration')" />
                        </x-ui.field>

                        <x-ui.field>
                            <x-ui.field-label for="monthly_income">{{ __('Penghasilan Bulanan') }}</x-ui.field-label>
                            <x-ui.input id="monthly_income" wire:model="monthly_income" type="number" min="0" required placeholder="0" />
                            <x-ui.field-error :messages="$errors->get('monthly_income')" />
                        </x-ui.field>

                        <x-ui.field>
                            <x-ui.field-label for="monthly_expense">{{ __('Pengeluaran Bulanan') }}</x-ui.field-label>
                            <x-ui.input id="monthly_expense" wire:model="monthly_expense" type="number" min="0" required placeholder="0" />
                            <x-ui.field-error :messages="$errors->get('monthly_expense')" />
                        </x-ui.field>

                        <x-ui.field class="sm:col-span-2">
                            <x-ui.field-label for="address">{{ __('Alamat') }}</x-ui.field-label>
                            <x-ui.textarea id="address" wire:model="address" rows="3" required placeholder="Alamat domisili saat ini" />
                            <x-ui.field-error :messages="$errors->get('address')" />
                        </x-ui.field>

                        <div class="flex justify-end sm:col-span-2">
                            <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="updateProfile">
                                {{ __('Simpan Perubahan') }}
                            </x-ui.button>
                        </div>
                    </form>
                </x-ui.card>
            </div>
        </div>
    </x-pages::settings.layout>
</section>
