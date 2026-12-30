<?php

namespace App\Filament\Resources\Loans\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RestructureRequestsRelationManager extends RelationManager
{
    protected static string $relationship = 'restructureRequests';

    protected static ?string $title = 'Pengajuan Restrukturisasi';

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

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('status')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Disetujui' => 'success',
                        'Ditolak' => 'danger',
                        default => 'warning',
                    }),
                TextColumn::make('type')
                    ->label('Jenis'),
                TextColumn::make('new_tenor_months')
                    ->label('Tenor Baru')
                    ->alignEnd()
                    ->placeholder('-'),
                TextColumn::make('new_interest_rate')
                    ->label('Bunga Baru (%)')
                    ->numeric(2)
                    ->suffix('%')
                    ->alignEnd()
                    ->placeholder('-'),
                TextColumn::make('reason')
                    ->label('Alasan')
                    ->wrap()
                    ->limit(80),
                TextColumn::make('requester.name')
                    ->label('Diajukan Oleh')
                    ->placeholder('-'),
                TextColumn::make('approver.name')
                    ->label('Diproses Oleh')
                    ->placeholder('-'),
                TextColumn::make('rejection_reason')
                    ->label('Alasan Penolakan')
                    ->placeholder('-')
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('processed_at')
                    ->label('Diproses')
                    ->dateTime()
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('created_at')
                    ->label('Diajukan')
                    ->dateTime(),
            ]);
    }
}
