<?php

namespace App\Filament\Pages;

use App\Modules\Banking\Services\BankingService;
use App\Modules\Lns\Models\Installment;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Services\LnsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Support\Collection;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use RuntimeException;

class Payment extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.payment';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|\UnitEnum|null $navigationGroup = 'LNS';

    protected static ?string $navigationLabel = 'Pembayaran Angsuran';

    protected static ?string $title = 'Pembayaran Angsuran';

    protected ?string $subheading = 'Catat pembayaran angsuran, denda, dan pembayaran dimuka nasabah.';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('lns.payment') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function bankInfo(): array
    {
        $banking = app(BankingService::class);
        $bank = $banking->bankAccount();

        return [
            'name' => $bank->name,
            'bank_name' => $bank->bank_name,
            'account_number' => $bank->account_number,
            'balance' => $banking->availableBankBalance($bank),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(Loan::query()->where('status', 'Aktif')->with(['customer.account']))
            ->columns([
                TextColumn::make('id')->label('ID')->sortable()->searchable(),
                TextColumn::make('customer.name')->label('Nasabah')->searchable(),
                TextColumn::make('customer.nik')->label('NIK')->searchable(),
                TextColumn::make('rekening_nasabah')
                    ->label('Rekening Nasabah')
                    ->getStateUsing(function (Loan $record): string {
                        $account = $record->customer?->account;

                        return $account === null
                            ? '-'
                            : $account->bank_name.' · '.$account->account_number
                                .' · Rp '.number_format((float) $account->balance, 2, ',', '.');
                    }),
                TextColumn::make('next_bill')
                    ->label('Tagihan Berikutnya')
                    ->getStateUsing(function (Loan $record): string {
                        $installment = $this->payableInstallments($record)->first();

                        if ($installment === null) {
                            return '-';
                        }

                        $overdueDays = $this->overdueDays($installment);

                        return 'Angsuran #'.$installment->number
                            .' - Jatuh tempo '.$installment->due_date->toDateString()
                            .($overdueDays > 0 ? ' - TERLAMBAT '.$overdueDays.' hari' : '')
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
                        Select::make('installment_count')
                            ->label('Jumlah Angsuran')
                            ->options(fn (Loan $record): array => $this->installmentCountOptions($record))
                            ->default(1)
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (mixed $state, Set $set, Loan $record): void {
                                $payable = $this->payableInstallments($record);
                                $set('amount', $payable->isEmpty()
                                    ? null
                                    : round($this->selectedOutstanding($payable, max(1, (int) $state)), 2));
                            })
                            ->helperText('Pembayaran selalu dimulai dari angsuran tertua dan berurutan.'),
                        TextInput::make('amount')
                            ->label('Nominal (boleh sebagian atau lebih untuk pembayaran dimuka)')
                            ->numeric()
                            ->required()
                            ->minValue(fn (Get $get, Loan $record): float => $this->minimumAmount(
                                $this->payableInstallments($record),
                                max(1, (int) ($get('installment_count') ?? 1)),
                            ))
                            ->default(fn (Loan $record): ?float => ($payable = $this->payableInstallments($record))->isEmpty()
                                ? null
                                : round($this->selectedOutstanding($payable, 1), 2))
                            ->helperText('Minimal Rp 100.000, kecuali pelunasan penuh tagihan di bawah Rp 100.000.'),
                        TextInput::make('reference')
                            ->label('Referensi')
                            ->required(),
                    ])
                    ->action(function (Loan $record, array $data): void {
                        try {
                            $payable = $this->payableInstallments($record);
                            $selected = $payable->take(max(1, (int) ($data['installment_count'] ?? 1)));

                            if ($selected->isEmpty()) {
                                throw new RuntimeException('Tidak ada angsuran yang dapat dibayar.');
                            }

                            $result = app(LnsService::class)->recordPayment($record->id, [
                                'installment_ids' => $selected->pluck('id')->all(),
                                'amount' => $data['amount'],
                                'reference' => $data['reference'],
                            ], auth()->id());

                            $numbers = $result['installment_numbers'] ?? [];

                            Notification::make()
                                ->success()
                                ->title('Pembayaran tercatat.')
                                ->body($numbers === []
                                    ? null
                                    : 'Angsuran ke-'.implode(', ', $numbers).' tercatat.')
                                ->send();
                        } catch (RuntimeException $exception) {
                            Notification::make()->danger()->title('Pembayaran gagal')->body($exception->getMessage())->send();
                        }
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
                        try {
                            app(LnsService::class)->payoff($record->id, [
                                'amount' => $data['amount'],
                                'reference' => $data['reference'],
                            ], auth()->id());

                            Notification::make()->success()->title('Pelunasan tercatat.')->send();
                        } catch (RuntimeException $exception) {
                            Notification::make()->danger()->title('Pelunasan gagal')->body($exception->getMessage())->send();
                        }
                    }),
                Action::make('topup')
                    ->label('Top Up Rekening')
                    ->form([
                        TextInput::make('amount')
                            ->label('Nominal Top Up')
                            ->numeric()
                            ->required()
                            ->minValue(1),
                        TextInput::make('description')
                            ->label('Catatan')
                            ->maxLength(255)
                            ->placeholder('Setoran dana ke rekening nasabah'),
                    ])
                    ->action(function (Loan $record, array $data): void {
                        try {
                            $banking = app(BankingService::class);
                            $account = $banking->ensureCustomerAccount($record->customer);
                            $transfer = $banking->topUp(
                                $account,
                                (float) $data['amount'],
                                (string) ($data['description'] ?? ''),
                                auth()->id(),
                            );

                            Notification::make()
                                ->success()
                                ->title('Saldo rekening ditambahkan.')
                                ->body('Saldo saat ini Rp '.number_format((float) ($transfer->customer_balance_after ?? 0), 2, ',', '.').'.')
                                ->send();
                        } catch (RuntimeException $exception) {
                            Notification::make()->danger()->title('Top up gagal')->body($exception->getMessage())->send();
                        }
                    }),
                Action::make('receipt')
                    ->label('Lihat Kwitansi')
                    ->url(fn (Loan $record): ?string => $this->receiptUrl($record))
                    ->visible(fn (Loan $record): bool => $record->payments()->exists()),
            ]);
    }

    /**
     * @return Collection<int, Installment>
     */
    private function payableInstallments(Loan $record): Collection
    {
        return $record->installments()
            ->whereIn('status', ['Belum Lunas', 'Sebagian'])
            ->orderBy('number')
            ->get();
    }

    private function overdueDays(Installment $installment): int
    {
        if ($installment->due_date === null || ! $installment->due_date->lt(today())) {
            return 0;
        }

        return max(0, (int) $installment->due_date->startOfDay()->diffInDays(today()));
    }

    /**
     * @param  Collection<int, Installment>  $payable
     */
    private function selectedOutstanding(Collection $payable, int $count): float
    {
        return round($payable
            ->take($count)
            ->sum(fn (Installment $installment): float => $installment->totalOutstanding()), 2);
    }

    /**
     * @param  Collection<int, Installment>  $payable
     */
    private function minimumAmount(Collection $payable, int $count): float
    {
        $total = $this->selectedOutstanding($payable, $count);

        return $total > 0 && $total < 100000 ? $total : 100000.0;
    }

    /**
     * @return array<int, string>
     */
    private function installmentCountOptions(Loan $record): array
    {
        $payable = $this->payableInstallments($record);
        $first = $payable->first();

        if ($first === null) {
            return [];
        }

        $options = [];
        $total = 0.0;
        $penalty = 0.0;
        $overdueDays = 0;

        foreach ($payable->values() as $index => $installment) {
            $count = $index + 1;
            $total += $installment->totalOutstanding();
            $penalty += (float) $installment->penalty_outstanding;
            $overdueDays = max($overdueDays, $this->overdueDays($installment));

            $range = $count === 1
                ? 'Angsuran #'.$first->number
                : 'Angsuran #'.$first->number.' s.d. #'.$installment->number;

            $label = $range
                .' - Total Rp '.number_format($total, 2, ',', '.')
                .($penalty > 0 ? ' (termasuk denda Rp '.number_format($penalty, 2, ',', '.').')' : '')
                .($overdueDays > 0 ? ' - TERLAMBAT '.$overdueDays.' hari' : '');

            $options[$count] = $label;
        }

        return $options;
    }

    private function receiptUrl(Loan $record): ?string
    {
        $payment = $record->payments()->latest('id')->first();

        return $payment === null ? null : PaymentReceipt::getUrl(['payment' => $payment->id]);
    }
}
