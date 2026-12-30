<?php

namespace App\Filament\Resources\LoanProducts\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LoanProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight('medium'),
                TextColumn::make('name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('min_amount')
                    ->label('Minimal')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('max_amount')
                    ->label('Maksimal')
                    ->money('IDR')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('min_tenor_months')
                    ->label('Tenor Min (bln)')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('max_tenor_months')
                    ->label('Tenor Maks (bln)')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('interest_rate')
                    ->label('Bunga (%)')
                    ->numeric(2)
                    ->suffix('%')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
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
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
