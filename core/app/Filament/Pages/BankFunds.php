<?php

namespace App\Filament\Pages;

use App\Modules\Banking\Services\BankingService;
use BackedEnum;
use Filament\Pages\Page;

class BankFunds extends Page
{
    protected string $view = 'filament.pages.bank-funds';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|\UnitEnum|null $navigationGroup = 'GLS';

    protected static ?string $navigationLabel = 'Dana Bank';

    protected static ?string $title = 'Dana Bank';

    protected ?string $subheading = 'Saldo rekening operasional dan mutasi transfer dana bank.';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->can('gls.view') || $user?->can('lns.disburse') || $user?->can('gls.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(): array
    {
        return app(BankingService::class)->bankSummary();
    }
}
