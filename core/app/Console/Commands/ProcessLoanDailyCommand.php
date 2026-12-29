<?php

namespace App\Console\Commands;

use App\Modules\Lns\Services\LnsServicingService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('lns:accrue-daily {--date= : Tanggal proses (YYYY-MM-DD), default hari ini}')]
#[Description('Menjalankan akrual bunga, denda, DPD, kolektibilitas, dan PPKA harian pinjaman aktif')]
class ProcessLoanDailyCommand extends Command
{
    public function handle(LnsServicingService $servicing): int
    {
        $date = $this->option('date');
        $summary = $servicing->processDaily(is_string($date) && $date !== '' ? $date : null);

        $this->info(sprintf(
            'Proses harian %s selesai: %d pinjaman, akrual bunga Rp %s, %d denda (Rp %s), perubahan PPKA Rp %s, %d notifikasi.',
            $summary['date'],
            $summary['loans_processed'],
            number_format($summary['interest_accrued'], 2, ',', '.'),
            $summary['penalties_created'],
            number_format($summary['penalties_amount'], 2, ',', '.'),
            number_format($summary['provision_change'], 2, ',', '.'),
            $summary['notifications_created'],
        ));

        return self::SUCCESS;
    }
}
