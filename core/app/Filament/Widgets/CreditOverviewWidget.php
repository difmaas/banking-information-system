<?php

namespace App\Filament\Widgets;

use App\Services\ReportService;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class CreditOverviewWidget extends StatsOverviewWidget
{
    public static function canView(): bool
    {
        return auth()->user()?->can('lns.view') ?? false;
    }

    protected function getStats(): array
    {
        $portfolio = app(ReportService::class)->portfolio();
        $total = $portfolio->count();
        $active = $portfolio->where('status', 'Aktif')->count();
        $outstanding = (float) $portfolio->sum('outstanding');

        return [
            Stat::make(__('Total pengajuan'), (string) $total)
                ->description(__('Seluruh pengajuan tercatat'))
                ->descriptionIcon(Heroicon::OutlinedDocumentText)
                ->color('gray'),
            Stat::make(__('Pinjaman aktif'), (string) $active)
                ->description(__('Portofolio berjalan'))
                ->descriptionIcon(Heroicon::OutlinedCheckCircle)
                ->color('success'),
            Stat::make(__('Total outstanding'), 'Rp '.number_format($outstanding))
                ->description(__('Sisa pokok seluruh pinjaman'))
                ->descriptionIcon(Heroicon::OutlinedBanknotes)
                ->color('primary'),
        ];
    }
}
