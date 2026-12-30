<?php

namespace App\Filament\Resources\Loans\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class LoansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('applied_at', 'desc')
            ->columns([
                TextColumn::make('customer.name')
                    ->label('Nasabah')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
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
                TextColumn::make('days_past_due')
                    ->label('DPD')
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('collectibility')
                    ->label('Kolektibilitas')
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Lancar' => 'success',
                        'Dalam Perhatian Khusus' => 'warning',
                        'Kurang Lancar', 'Diragukan', 'Macet' => 'danger',
                        default => 'gray',
                    })
                    ->placeholder('-'),
                TextColumn::make('applied_at')
                    ->label('Diajukan')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('penalty_outstanding')
                    ->label('Denda')
                    ->money('IDR')
                    ->alignEnd()
                    ->toggleable(isToggledHiddenByDefault: true),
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
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ]);
    }
}
