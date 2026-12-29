<?php

namespace App\Filament\Pages;

use App\Modules\Lns\Models\Payment;
use Filament\Pages\Page;
use Filament\Panel;

class PaymentReceipt extends Page
{
    protected string $view = 'filament.pages.payment-receipt';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Kwitansi Pembayaran';

    protected ?string $subheading = 'Bukti transaksi pembayaran angsuran nasabah.';

    public Payment $payment;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('lns.payment') ?? false;
    }

    public static function getRoutePath(Panel $panel): string
    {
        return '/payment-receipt/{payment}';
    }

    public function mount(Payment $payment): void
    {
        $this->payment = $payment;
    }
}
