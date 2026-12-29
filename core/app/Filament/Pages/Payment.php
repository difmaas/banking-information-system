<?php

namespace App\Filament\Pages;

use App\Modules\Lns\Models\Installment;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Services\LnsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;

class Payment extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.payment';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|\UnitEnum|null $navigationGroup = 'LNS';

    protected static ?string $navigationLabel = 'Pembayaran Angsuran';

    protected static ?string $title = 'Pembayaran Angsuran';

    protected ?string $subheading = 'Catat pembayaran angsuran, denda, dan pembayaran dimuka nasabah.';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('lns.payment') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Loan::query()->where('status', 'Aktif')->with('customer'))
            ->columns([
                TextColumn::make('id')->label('ID')->sortable()->searchable(),
                TextColumn::make('customer.name')->label('Nasabah')->searchable(),
                TextColumn::make('customer.nik')->label('NIK')->searchable(),
                TextColumn::make('next_bill')
                    ->label('Tagihan Berikutnya')
                    ->getStateUsing(function (Loan $record): string {
                        $installment = $record->installments()
                            ->whereIn('status', ['Belum Lunas', 'Sebagian'])
                            ->orderBy('number')
                            ->first();

                        if ($installment === null) {
                            return '-';
                        }

                        return 'Angsuran #'.$installment->number
                            .' - Jatuh tempo '.$installment->due_date->toDateString()
                            .' - Sisa Rp '.number_format($installment->totalOutstanding(), 2, ',', '.')
                            .($installment->penalty_outstanding > 0
                                ? ' (termasuk denda Rp '.number_format((float) $installment->penalty_outstanding, 2, ',', '.').')'
                                : '');
                    }),
                TextColumn::make('amount')->label('Nominal')->money('IDR'),
                TextColumn::make('outstanding')->label('Sisa Pokok')->money('IDR'),
                TextColumn::make('penalty_outstanding')->label('Denda')->money('IDR'),
                TextColumn::make('advance_balance')->label('Dimuka')->money('IDR'),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('pay')
                    ->label('Bayar Angsuran')
                    ->form([
                        Select::make('installment_id')
                            ->label('Tagihan Angsuran')
                            ->options(fn (Loan $record): array => $record->installments()
                                ->whereIn('status', ['Belum Lunas', 'Sebagian'])
                                ->orderBy('number')
                                ->get()
                                ->mapWithKeys(fn (Installment $installment): array => [
                                    $installment->id => 'Angsuran #'.$installment->number
                                        .' - Jatuh tempo '.$installment->due_date->toDateString()
                                        .' - Sisa Rp '.number_format($installment->totalOutstanding(), 2, ',', '.'),
                                ])
                                ->all())
                            ->default(fn (Loan $record): ?int => ($id = $record->installments()
                                ->whereIn('status', ['Belum Lunas', 'Sebagian'])
                                ->orderBy('number')
                                ->value('id')) === null ? null : (int) $id)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (mixed $state, Set $set, Loan $record): void {
                                $installment = $record->installments()->find((int) $state);
                                $set('amount', $installment === null ? null : $installment->totalOutstanding());
                            }),
                        TextInput::make('amount')
                            ->label('Nominal (boleh sebagian atau lebih untuk pembayaran dimuka)')
                            ->numeric()
                            ->required()
                            ->default(fn (Loan $record): ?float => ($installment = $record->installments()
                                ->whereIn('status', ['Belum Lunas', 'Sebagian'])
                                ->orderBy('number')
                                ->first()) === null ? null : $installment->totalOutstanding()),
                        TextInput::make('reference')
                            ->label('Referensi')
                            ->required(),
                    ])
                    ->action(function (Loan $record, array $data): void {
                        $installment = $record->installments()
                            ->whereIn('status', ['Belum Lunas', 'Sebagian'])
                            ->findOrFail((int) $data['installment_id']);

                        app(LnsService::class)->recordPayment($record->id, [
                            'installment_id' => $installment->id,
                            'amount' => $data['amount'],
                            'reference' => $data['reference'],
                        ], auth()->id());

                        Notification::make()->success()->title('Pembayaran tercatat.')->send();
                    }),
                Action::make('payoff')
                    ->label('Pelunasan')
                    ->form([
                        TextInput::make('amount')
                            ->label('Nominal Pelunasan')
                            ->numeric()
                            ->required()
                            ->default(fn (Loan $record): float => app(LnsService::class)->payoffQuote($record->id)['total']),
                        TextInput::make('reference')
                            ->label('Referensi')
                            ->required(),
                    ])
                    ->action(function (Loan $record, array $data): void {
                        app(LnsService::class)->payoff($record->id, [
                            'amount' => $data['amount'],
                            'reference' => $data['reference'],
                        ], auth()->id());

                        Notification::make()->success()->title('Pelunasan tercatat.')->send();
                    }),
                Action::make('receipt')
                    ->label('Lihat Kwitansi')
                    ->url(fn (Loan $record): ?string => $this->receiptUrl($record))
                    ->visible(fn (Loan $record): bool => $record->payments()->exists()),
            ]);
    }

    private function receiptUrl(Loan $record): ?string
    {
        $payment = $record->payments()->latest('id')->first();

        return $payment === null ? null : PaymentReceipt::getUrl(['payment' => $payment->id]);
    }
}
