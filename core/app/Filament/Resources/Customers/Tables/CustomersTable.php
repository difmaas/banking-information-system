<?php

namespace App\Filament\Resources\Customers\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Nasabah')
                    ->searchable()
                    ->sortable()
                    ->weight('medium'),
                TextColumn::make('nik')
                    ->label('NIK')
                    ->searchable()
                    ->fontFamily('mono')
                    ->size('sm'),
                TextColumn::make('phone')
                    ->label('Nomor HP')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('occupation')
                    ->label('Pekerjaan')
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('monthly_income')
                    ->label('Penghasilan')
                    ->money('IDR')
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
                TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('channel_user_id')
                    ->label('ID Channel')
                    ->numeric()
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
