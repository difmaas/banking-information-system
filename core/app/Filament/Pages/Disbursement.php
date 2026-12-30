<?php

namespace App\Filament\Pages;

use App\Modules\Banking\Services\BankingService;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Services\LnsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use RuntimeException;

class Disbursement extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.disbursement';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|\UnitEnum|null $navigationGroup = 'LNS';

    protected static ?string $navigationLabel = 'Akad & Pencairan';

    protected static ?string $title = 'Akad & Pencairan';

    protected ?string $subheading = 'Proses akad kredit dan pencairan pinjaman yang telah disetujui.';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('lns.disburse') ?? false;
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
            ->query(Loan::query()->where('status', 'Disetujui')->with(['customer.account', 'akad']))
            ->columns([
                TextColumn::make('id')->label('ID')->sortable(),
                TextColumn::make('customer.name')->label('Nasabah')->searchable(),
                TextColumn::make('amount')->label('Nominal')->money('IDR'),
                TextColumn::make('tenor_months')->label('Tenor'),
                TextColumn::make('rekening_tujuan')
                    ->label('Rekening Tujuan')
                    ->getStateUsing(function (Loan $record): string {
                        $account = $record->customer?->account;

                        return $account === null
                            ? '-'
                            : $account->bank_name.' · '.$account->account_number;
                    }),
                TextColumn::make('akad')
                    ->label('Akad')
                    ->formatStateUsing(fn (Loan $record): string => $record->akad === null ? 'Belum dicatat' : 'Sudah ditandatangani')
                    ->badge()
                    ->color(fn (Loan $record): string => $record->akad === null ? 'warning' : 'success'),
                TextColumn::make('status')->badge(),
            ])
            ->recordActions([
                Action::make('akad')
                    ->label('Catat Akad')
                    ->visible(fn (Loan $record): bool => $record->akad === null)
                    ->form([
                        TextInput::make('signer_name')
                            ->label('Nama Penandatangan')
                            ->required()
                            ->maxLength(255),
                        DateTimePicker::make('signed_at')
                            ->label('Waktu Tanda Tangan')
                            ->required()
                            ->default(now()),
                        Textarea::make('note')
                            ->label('Catatan')
                            ->rows(2),
                    ])
                    ->action(function (Loan $record, array $data): void {
                        try {
                            app(LnsService::class)->recordAkad($record->id, $data, auth()->id());

                            Notification::make()->success()->title('Akad tercatat.')->send();
                        } catch (RuntimeException $exception) {
                            Notification::make()->danger()->title('Gagal mencatat akad')->body($exception->getMessage())->send();
                        }
                    }),
                Action::make('disburse')
                    ->label('Cairkan')
                    ->visible(fn (Loan $record): bool => $record->akad !== null)
                    ->requiresConfirmation()
                    ->action(function (Loan $record): void {
                        try {
                            app(LnsService::class)->disburse($record->id, auth()->id());

                            $account = $record->customer?->account;
                            $destination = $account === null
                                ? ''
                                : ' ke rekening '.$account->bank_name.' '.$account->account_number;

                            Notification::make()
                                ->success()
                                ->title('Kredit dicairkan.')
                                ->body('Dana pinjaman telah ditransfer'.$destination.'.')
                                ->send();
                        } catch (RuntimeException $exception) {
                            Notification::make()->danger()->title('Pencairan gagal')->body($exception->getMessage())->send();
                        }
                    }),
            ]);
    }
}
