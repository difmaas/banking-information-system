<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Modules\Banking\Models\FundTransfer;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class AccountTransfersRelationManager extends RelationManager
{
    protected static string $relationship = 'accountTransfers';

    protected static ?string $title = 'Mutasi Rekening Nasabah';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('cis.view') ?? false;
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('reference')
            ->columns([
                TextColumn::make('transferred_at')->label('Waktu')->dateTime()->sortable(),
                TextColumn::make('reference')->label('Referensi'),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->formatStateUsing(fn (FundTransfer $record): string => $record->typeLabel()),
                TextColumn::make('direction')
                    ->label('Arah')
                    ->formatStateUsing(fn (FundTransfer $record): string => $record->direction === 'in' ? 'Masuk' : 'Keluar')
                    ->badge()
                    ->color(fn (FundTransfer $record): string => $record->direction === 'in' ? 'success' : 'warning'),
                TextColumn::make('amount')->label('Nominal')->money('IDR'),
                TextColumn::make('customer_balance_after')->label('Saldo Setelah')->money('IDR'),
                TextColumn::make('description')->label('Keterangan')->limit(40),
            ])
            ->defaultSort('transferred_at', 'desc')
            ->paginated([10, 25, 50]);
    }
}
