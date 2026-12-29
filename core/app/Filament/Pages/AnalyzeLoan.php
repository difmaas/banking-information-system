<?php

namespace App\Filament\Pages;

use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Services\LnsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;

class AnalyzeLoan extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.analyze-loan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static string|\UnitEnum|null $navigationGroup = 'LNS';

    protected static ?string $navigationLabel = 'Analisis Kelayakan';

    protected static ?string $title = 'Analisis Kelayakan';

    protected ?string $subheading = 'Input hasil survei dan jaminan untuk menilai kelayakan pengajuan.';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('lns.analyze') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Loan::query()->where('status', 'Verifikasi')->with('customer'))
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('customer.name')->label('Nasabah')->searchable(),
                TextColumn::make('amount')->label('Nominal')->money('IDR'),
                TextColumn::make('criteria')
                    ->label('4 Kriteria')
                    ->formatStateUsing(fn (Loan $record): string => $this->criteriaLabel($record)),
                TextColumn::make('recommendation')
                    ->label('Rekomendasi Sistem')
                    ->getStateUsing(fn (Loan $record): string => $this->criteria($record)['recommendation'])
                    ->badge()
                    ->color(fn (string $state): string => $state === 'Layak' ? 'success' : 'danger'),
            ])
            ->recordActions([
                Action::make('criteria')
                    ->label('Lihat Kriteria')
                    ->color('gray')
                    ->modalHeading(fn (Loan $record): string => 'Kriteria Kelayakan #'.$record->id)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->modalContent(fn (Loan $record): View => view('filament.partials.loan-criteria', [
                        'criteria' => $this->criteria($record),
                    ])),
                Action::make('analyze')
                    ->label('Input Analisis')
                    ->form([
                        Textarea::make('survey_result')
                            ->label('Hasil Survei')
                            ->required()
                            ->rows(3),
                        Textarea::make('collateral')
                            ->label('Data Jaminan')
                            ->required()
                            ->rows(3),
                        TextInput::make('collateral_value')
                            ->label('Nilai Jaminan (Rp)')
                            ->numeric()
                            ->minValue(0),
                    ])
                    ->action(function (Loan $record, array $data): void {
                        $result = app(LnsService::class)->analyze($record->id, auth()->id(), $data);

                        Notification::make()
                            ->success()
                            ->title('Analisis tersimpan: '.$result['recommendation'])
                            ->send();
                    }),
            ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function criteria(Loan $record): array
    {
        return app(LnsService::class)->analysisCriteria($record->id);
    }

    private function criteriaLabel(Loan $record): string
    {
        $criteria = $this->criteria($record);

        $items = [
            'Kolektibilitas' => $criteria['collectibility_ok'],
            'Pekerjaan' => $criteria['employment_ok'],
            'Penghasilan' => $criteria['income_ok'],
            'Riwayat Kredit' => $criteria['credit_history_ok'],
        ];

        return collect($items)
            ->map(fn (bool $ok, string $label): string => $label.': '.($ok ? 'Sesuai' : 'Tidak'))
            ->join(' | ');
    }
}
