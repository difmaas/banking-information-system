<?php

namespace App\Filament\Resources\Loans\Schemas;

use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\LoanAnalysis;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class LoanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('customer.name')
                    ->label('Customer'),
                TextEntry::make('loan_product_id')
                    ->numeric(),
                TextEntry::make('amount')
                    ->numeric(),
                TextEntry::make('tenor_months')
                    ->numeric(),
                TextEntry::make('purpose')
                    ->label('Tujuan Pengajuan')
                    ->placeholder('-'),
                TextEntry::make('interest_rate')
                    ->numeric(),
                TextEntry::make('status'),
                TextEntry::make('analysis_analyst')
                    ->label('Analis')
                    ->state(fn (Loan $loan): string => self::latestAnalysis($loan)?->analyst?->name ?? '-'),
                TextEntry::make('analysis_criteria')
                    ->label('4 Kriteria')
                    ->state(fn (Loan $loan): string => self::criteriaSummary(self::latestAnalysis($loan)))
                    ->columnSpanFull(),
                TextEntry::make('analysis_recommendation')
                    ->label('Rekomendasi Sistem')
                    ->state(fn (Loan $loan): string => self::latestAnalysis($loan)?->recommendation ?? '-')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Layak' ? 'success' : 'danger'),
                TextEntry::make('analysis_survey')
                    ->label('Hasil Survei')
                    ->state(fn (Loan $loan): string => self::latestAnalysis($loan)?->survey_result ?? '-')
                    ->columnSpanFull(),
                TextEntry::make('analysis_collateral')
                    ->label('Data Jaminan')
                    ->state(fn (Loan $loan): string => self::latestAnalysis($loan)?->collateral ?? '-')
                    ->columnSpanFull(),
                TextEntry::make('outstanding')
                    ->label('Sisa Pokok')
                    ->money('IDR'),
                TextEntry::make('accrued_interest')
                    ->label('Bunga Terakrual')
                    ->money('IDR'),
                TextEntry::make('penalty_outstanding')
                    ->label('Denda Terutang')
                    ->money('IDR'),
                TextEntry::make('advance_balance')
                    ->label('Pembayaran Dimuka')
                    ->money('IDR'),
                TextEntry::make('days_past_due')
                    ->label('Hari Tunggakan (DPD)')
                    ->numeric(),
                TextEntry::make('collectibility')
                    ->label('Kolektibilitas')
                    ->badge(),
                TextEntry::make('last_accrued_on')
                    ->label('Akrual Terakhir')
                    ->date()
                    ->placeholder('-'),
                TextEntry::make('written_off_at')
                    ->label('Tanggal Penghapusan')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('applied_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('approved_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('disbursed_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }

    private static function latestAnalysis(Loan $loan): ?LoanAnalysis
    {
        return $loan->analyses()->with('analyst')->latest('id')->first();
    }

    private static function criteriaSummary(?LoanAnalysis $analysis): string
    {
        if ($analysis === null) {
            return '-';
        }

        $items = [
            'Kolektibilitas' => $analysis->collectibility_ok,
            'Pekerjaan' => $analysis->employment_ok,
            'Penghasilan' => $analysis->income_ok,
            'Riwayat Kredit' => $analysis->credit_history_ok,
        ];

        return collect($items)
            ->map(fn (bool $ok, string $label): string => $label.': '.($ok ? 'Sesuai' : 'Tidak'))
            ->join(' | ');
    }
}
