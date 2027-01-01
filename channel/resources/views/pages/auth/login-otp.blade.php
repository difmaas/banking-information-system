<x-layouts::auth :title="__('Verifikasi OTP')">
    <div class="flex flex-col gap-6">
        <x-auth-header
            :title="__('Verifikasi kode OTP')"
            :description="__('Masukkan 6 digit kode yang telah dikirim ke :email.', ['email' => $maskedEmail])"
        />

        <x-auth-session-status :status="session('status')" />

        @if ($errors->any())
            <x-ui.alert tone="danger">
                <x-lucide-circle-alert />
                <x-ui.alert-description>
                    {{ $errors->first() }}
                </x-ui.alert-description>
            </x-ui.alert>
        @endif

        <form method="POST" action="{{ route('login.otp.verify') }}" class="flex flex-col gap-5">
            @csrf

            <x-ui.field>
                <x-ui.field-label for="otp_code">{{ __('Kode OTP') }}</x-ui.field-label>
                <x-ui.input
                    id="otp_code"
                    name="otp_code"
                    type="text"
                    inputmode="numeric"
                    maxlength="6"
                    autocomplete="one-time-code"
                    :value="old('otp_code')"
                    required
                    autofocus
                    placeholder="••••••"
                    class="text-center text-lg font-extrabold tracking-[0.4em]"
                />
                <x-ui.field-error :messages="$errors->get('otp_code')" />
                <x-ui.field-description>
                    {{ __('Kode berlaku sampai :time dan hanya dapat digunakan sekali.', ['time' => $expiresAt->format('H:i')]) }}
                </x-ui.field-description>
            </x-ui.field>

            <x-ui.button type="submit" class="w-full" data-test="login-otp-button">
                {{ __('Verifikasi dan Masuk') }}
            </x-ui.button>
        </form>

        <form method="POST" action="{{ route('login.otp.resend') }}">
            @csrf
            <x-ui.button type="submit" variant="outline" class="w-full" data-test="login-otp-resend-button">
                {{ __('Kirim ulang kode OTP') }}
            </x-ui.button>
        </form>

        <div class="text-center text-sm text-muted-foreground">
            <x-ui.button variant="link" href="{{ route('login') }}" wire:navigate>
                {{ __('Kembali ke halaman masuk') }}
            </x-ui.button>
        </div>
    </div>
</x-layouts::auth>
