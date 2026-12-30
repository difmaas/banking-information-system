<?php

namespace App\Filament\Resources\Journals\Tables;

use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class JournalsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('date', 'desc')
            ->columns([
                TextColumn::make('date')
                    ->label('Tanggal')
                    ->date()
                    ->sortable(),
                TextColumn::make('reference')
                    ->label('Referensi')
                    ->searchable()
                    ->fontFamily('mono')
                    ->size('sm')
                    ->weight('medium'),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->searchable()
                    ->limit(60)
                    ->wrap(),
                TextColumn::make('lines_count')
                    ->label('Baris')
                    ->counts('lines')
                    ->alignEnd(),
                TextColumn::make('source_type')
                    ->label('Sumber')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('source_id')
                    ->label('ID Sumber')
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
