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
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PaymentsRelationManager extends RelationManager
{
    protected static string $relationship = 'payments';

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
                    ->relationship('installment', 'id'),
                TextInput::make('amount')
                    ->required()
                    ->numeric(),
                DateTimePicker::make('paid_at')
                    ->required(),
                TextInput::make('reference')
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reference')
            ->columns([
                TextColumn::make('installment.id')
                    ->searchable(),
                TextColumn::make('type')->badge(),
                TextColumn::make('amount')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('principal_amount')
                    ->label('Pokok')
                    ->numeric(),
                TextColumn::make('interest_amount')
                    ->label('Bunga')
                    ->numeric(),
                TextColumn::make('penalty_amount')
                    ->label('Denda')
                    ->numeric(),
                TextColumn::make('advance_amount')
                    ->label('Dimuka')
                    ->numeric(),
                IconColumn::make('reversed')
                    ->label('Dibatalkan')
                    ->state(fn (Payment $record): bool => $record->isReversed())
                    ->boolean(),
                TextColumn::make('paid_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('reference')
                    ->searchable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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
