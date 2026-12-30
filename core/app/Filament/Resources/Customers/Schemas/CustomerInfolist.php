<?php

namespace App\Filament\Resources\Customers\Schemas;

use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class CustomerInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('channel_user_id')
                    ->numeric(),
                TextEntry::make('nik'),
                TextEntry::make('name'),
                TextEntry::make('email')
                    ->label('Email address'),
                TextEntry::make('phone')
                    ->placeholder('-'),
                TextEntry::make('address')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('occupation')
                    ->placeholder('-'),
                TextEntry::make('work_duration')
                    ->label('Lama Bekerja (tahun)')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('monthly_income')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('monthly_expense')
                    ->numeric()
                    ->placeholder('-'),
                TextEntry::make('collectibility'),
                TextEntry::make('account.bank_name')
                    ->label('Bank')
                    ->placeholder('-'),
                TextEntry::make('account.account_number')
                    ->label('Nomor Rekening')
                    ->placeholder('-'),
                TextEntry::make('account.balance')
                    ->label('Saldo Rekening')
                    ->formatStateUsing(fn ($state): string => $state === null ? '-' : 'Rp '.number_format((float) $state, 2, ',', '.'))
                    ->placeholder('-'),
                TextEntry::make('created_at')
                    ->dateTime()
                    ->placeholder('-'),
                TextEntry::make('updated_at')
                    ->dateTime()
                    ->placeholder('-'),
            ]);
    }
}
