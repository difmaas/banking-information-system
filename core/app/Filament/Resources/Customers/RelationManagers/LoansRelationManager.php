<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class LoansRelationManager extends RelationManager
{
    protected static string $relationship = 'loans';

    protected static ?string $title = 'Pinjaman';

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
                TextInput::make('loan_product_id')
                    ->label('Produk')
                    ->required()
                    ->numeric(),
                TextInput::make('amount')
                    ->label('Nominal')
                    ->required()
                    ->numeric(),
                TextInput::make('tenor_months')
                    ->label('Tenor (bulan)')
                    ->required()
                    ->numeric(),
                TextInput::make('interest_rate')
                    ->label('Bunga (%)')
                    ->required()
                    ->numeric(),
                DateTimePicker::make('applied_at')
                    ->label('Diajukan'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->defaultSort('applied_at', 'desc')
            ->columns([
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('amount')
                    ->label('Nominal')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('outstanding')
                    ->label('Outstanding')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('tenor_months')
                    ->label('Tenor (bln)')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('interest_rate')
                    ->label('Bunga (%)')
                    ->numeric(2)
                    ->suffix('%')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Aktif', 'Lunas', 'Disetujui' => 'success',
                        'Ditolak' => 'danger',
                        'Analisis', 'Verifikasi' => 'warning',
                        default => 'gray',
                    })
                    ->searchable(),
                TextColumn::make('applied_at')
                    ->label('Diajukan')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('approved_at')
                    ->label('Disetujui')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('disbursed_at')
                    ->label('Dicairkan')
                    ->dateTime()
                    ->sortable()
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
