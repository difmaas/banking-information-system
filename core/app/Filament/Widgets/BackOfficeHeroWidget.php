<?php

namespace App\Filament\Widgets;

use App\Filament\Pages\AnalyzeLoan;
use App\Filament\Pages\Approval;
use App\Filament\Pages\AuditTrail;
use App\Filament\Pages\CreditReport;
use App\Filament\Pages\Disbursement;
use App\Filament\Pages\FinancialReport;
use App\Filament\Pages\Payment;
use App\Filament\Pages\VerifyLoan;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\User;
use BackedEnum;
use Filament\Support\Icons\Heroicon;
use Filament\Widgets\Widget;

class BackOfficeHeroWidget extends Widget
{
    protected string $view = 'filament.widgets.back-office-hero';

    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = -3;

    protected static ?bool $isLazyLoaded = false;

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return [
            'userName' => $user?->name ?? 'Pengguna',
            'roleLabel' => $this->roleLabel($user),
            'greeting' => $this->greeting(),
            'date' => now()->locale('id')->translatedFormat('l, j F Y'),
            'shortcuts' => $this->shortcuts($user),
        ];
    }

    private function roleLabel(?User $user): string
    {
        $role = $user?->getRoleNames()->first();

        return match ($role) {
            'Admin' => 'Administrator',
            'StafKredit' => 'Staf Kredit',
            'AnalisKredit' => 'Analis Kredit',
            'Komite' => 'Komite Kredit',
            'Teller' => 'Teller',
            default => 'Pengguna Internal',
        };
    }

    private function greeting(): string
    {
        return match (true) {
            now()->hour < 11 => 'Selamat pagi',
            now()->hour < 15 => 'Selamat siang',
            now()->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    /**
     * @return array<int, array{label: string, description: string, url: string, icon: BackedEnum}>
     */
    private function shortcuts(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $items = [
            ['lns.verify', 'Verifikasi Awal', 'Periksa pengajuan baru', VerifyLoan::getUrl(), Heroicon::OutlinedClipboardDocumentCheck],
            ['lns.analyze', 'Analisis Kelayakan', 'Input survei dan jaminan', AnalyzeLoan::getUrl(), Heroicon::OutlinedMagnifyingGlass],
            ['lns.approve', 'Persetujuan', 'Tinjau pengajuan siap putus', Approval::getUrl(), Heroicon::OutlinedHandThumbUp],
            ['lns.disburse', 'Akad & Pencairan', 'Proses akad dan pencairan', Disbursement::getUrl(), Heroicon::OutlinedBanknotes],
            ['lns.payment', 'Pembayaran Angsuran', 'Catat pembayaran nasabah', Payment::getUrl(), Heroicon::OutlinedReceiptPercent],
            ['reports.view', 'Laporan Kredit', 'Portofolio, aging, dan provisi', CreditReport::getUrl(), Heroicon::OutlinedChartBar],
            ['gls.view', 'Laporan Keuangan', 'Neraca dan buku besar', FinancialReport::getUrl(), Heroicon::OutlinedBookOpen],
            ['audit.view', 'Audit Trail', 'Jejak aktivitas pengguna', AuditTrail::getUrl(), Heroicon::OutlinedClock],
            ['cis.view', 'Nasabah', 'Data dan profil nasabah', CustomerResource::getUrl('index'), Heroicon::OutlinedUsers],
        ];

        $shortcuts = [];

        foreach ($items as [$permission, $label, $description, $url, $icon]) {
            if ($user->can($permission)) {
                $shortcuts[] = [
                    'label' => $label,
                    'description' => $description,
                    'url' => $url,
                    'icon' => $icon,
                ];
            }
        }

        return $shortcuts;
    }
}
