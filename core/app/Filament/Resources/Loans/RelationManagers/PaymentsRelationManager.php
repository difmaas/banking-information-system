<?php

namespace App\Filament\Resources\Loans\RelationManagers;

use App\Modules\Lns\Models\Payment;
use App\Modules\Lns\Services\LnsService;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

    protected static ?string $title = 'Pembayaran';

    protected function canCreate(): bool
    {
        return false;
    }

    protected function canEdit(Model $record): bool
    {
        return false;
    }

    protected function canDelete(Model $record): bool
    {
        return false;
    }

    protected function canAssociate(): bool
    {
        return false;
    }

    protected function canDissociate(Model $record): bool
    {
        return false;
    }

    protected function canDeleteAny(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('installment_id')
                    ->label('Angsuran')
                    ->relationship('installment', 'id'),
                TextInput::make('amount')
                    ->label('Nominal')
                    ->required()
                    ->numeric(),
                DateTimePicker::make('paid_at')
                    ->label('Tanggal Bayar')
                    ->required(),
                TextInput::make('reference')
                    ->label('Referensi')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reference')
            ->defaultSort('paid_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['allocations.installment', 'reversal']))
            ->columns([
                TextColumn::make('reference')
                    ->label('Referensi')
                    ->searchable()
                    ->fontFamily('mono')
                    ->size('sm')
                    ->weight('medium'),
                TextColumn::make('installment_numbers')
                    ->label('Angsuran Ke')
                    ->state(function (Payment $record): string {
                        $numbers = $record->installmentNumbers();

                        return $numbers === [] ? '-' : implode(', ', $numbers);
                    })
                    ->alignEnd()
                    ->placeholder('-'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'payment' => 'Angsuran',
                        'reversal' => 'Pembatalan',
                        'advance' => 'Dimuka',
                        default => (string) $state,
                    }),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('paid_at')
                    ->label('Tanggal Bayar')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('reversed')
                    ->label('Status')
                    ->badge()
                    ->state(fn (Payment $record): string => $record->isReversed() ? 'Dibatalkan' : 'Sah')
                    ->color(fn (string $state): string => $state === 'Dibatalkan' ? 'danger' : 'success'),
                TextColumn::make('principal_amount')
                    ->label('Pokok')
                    ->money('IDR')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('interest_amount')
                    ->label('Bunga')
                    ->money('IDR')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('penalty_amount')
                    ->label('Denda')
                    ->money('IDR')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('advance_amount')
                    ->label('Dimuka')
                    ->money('IDR')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->recordActions([
                Action::make('reverse')
                    ->label('Batalkan')
                    ->color('danger')
                    ->visible(fn (Payment $record): bool => auth()->user()?->can('lns.reverse') === true
                        && $record->reversal === null
                        && $record->loan?->status !== 'Dihapuskan')
                    ->form([
                        Textarea::make('reason')
                            ->label('Alasan pembatalan')
                            ->required(),
                    ])
                    ->action(function (Payment $record, array $data): void {
                        app(LnsService::class)->reversePayment($record->id, (string) $data['reason'], auth()->id());

                        Notification::make()->success()->title('Pembayaran dibatalkan.')->send();
                    }),
            ]);
    }
}
