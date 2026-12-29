<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Contracts\Support\Htmlable;

class Login extends BaseLogin
{
    public function getTitle(): string|Htmlable
    {
        return __('Masuk');
    }

    public function getHeading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return __('Verifikasi Lanjutan');
        }

        return __('Masuk ke Back-Office');
    }

    public function getSubheading(): string|Htmlable|null
    {
        if (filled($this->userUndertakingMultiFactorAuthentication)) {
            return __('Selesaikan verifikasi untuk melanjutkan.');
        }

        return __('Gunakan akun internal Anda untuk mengelola operasional kredit.');
    }
}
