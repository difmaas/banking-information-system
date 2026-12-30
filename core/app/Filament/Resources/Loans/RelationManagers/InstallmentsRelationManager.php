<?php

namespace App\Filament\Resources\Loans\RelationManagers;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class InstallmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'installments';

    protected static ?string $title = 'Angsuran';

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
                TextInput::make('number')
                    ->label('Angsuran Ke')
                    ->required()
                    ->numeric(),
                DatePicker::make('due_date')
                    ->label('Jatuh Tempo')
                    ->required(),
                TextInput::make('amount')
                    ->label('Nominal')
                    ->required()
                    ->numeric(),
                TextInput::make('principal')
                    ->label('Pokok')
                    ->required()
                    ->numeric(),
                TextInput::make('interest')
                    ->label('Bunga')
                    ->required()
                    ->numeric(),
                TextInput::make('status')
                    ->label('Status')
                    ->required()
                    ->default('Belum Lunas'),
                DateTimePicker::make('paid_at')
                    ->label('Dibayar'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->defaultSort('number')
            ->columns([
                TextColumn::make('number')
                    ->label('Ke')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->label('Jatuh Tempo')
                    ->date()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('principal')
                    ->label('Pokok')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('interest')
                    ->label('Bunga')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Lunas' => 'success',
                        'Belum Lunas' => 'warning',
                        default => 'gray',
                    })
                    ->searchable(),
                TextColumn::make('paid_at')
                    ->label('Dibayar')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-'),
                TextColumn::make('paid_principal')
                    ->label('Pokok Dibayar')
                    ->money('IDR')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('paid_interest')
                    ->label('Bunga Dibayar')
                    ->money('IDR')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('paid_penalty')
                    ->label('Denda Dibayar')
                    ->money('IDR')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('penalty_outstanding')
                    ->label('Denda Terutang')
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
            ]);
    }
}
