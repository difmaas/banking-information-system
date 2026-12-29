<?php

namespace App\Filament\Widgets;

use App\Services\ReportService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class JournalOverviewWidget extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return auth()->user()?->can('gls.view') ?? false;
    }

    protected function getStats(): array
    {
        $trial = app(ReportService::class)->trialBalance();
        $balanced = (bool) $trial['balanced'];

        return [
            Stat::make(__('Total debit'), 'Rp '.number_format($trial['total_debit']))
                ->description(__('Mutasi debit tercatat'))
                ->descriptionIcon(Heroicon::OutlinedArrowsRightLeft)
                ->color('primary'),
            Stat::make(__('Total kredit'), 'Rp '.number_format($trial['total_credit']))
                ->description(__('Mutasi kredit tercatat'))
                ->descriptionIcon(Heroicon::OutlinedArrowsRightLeft)
                ->color('info'),
            Stat::make(__('Status neraca'), $balanced ? __('Seimbang') : __('Tidak seimbang'))
                ->description($balanced ? __('Saldo debit dan kredit seimbang') : __('Periksa jurnal tidak seimbang'))
                ->descriptionIcon($balanced ? Heroicon::OutlinedCheckCircle : Heroicon::OutlinedExclamationTriangle)
                ->descriptionColor($balanced ? 'success' : 'danger')
                ->color($balanced ? 'success' : 'danger'),
        ];
    }
}
