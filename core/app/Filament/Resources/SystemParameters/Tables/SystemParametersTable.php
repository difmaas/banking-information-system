<?php

namespace App\Filament\Resources\SystemParameters\Tables;

use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class SystemParametersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('key')
            ->columns([
                TextColumn::make('key')
                    ->label('Kunci')
                    ->searchable()
                    ->sortable()
                    ->fontFamily('mono')
                    ->weight('medium'),
                TextColumn::make('value')
                    ->label('Nilai')
                    ->searchable()
                    ->limit(50)
                    ->wrap(),
                TextColumn::make('description')
                    ->label('Keterangan')
                    ->limit(60)
                    ->wrap()
                    ->placeholder('-'),
                TextColumn::make('updated_at')
                    ->label('Diperbarui')
                    ->dateTime()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
