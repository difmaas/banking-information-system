<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Modules\Cis\Models\CustomerDocument;
use Filament\Actions\Action;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    protected static ?string $title = 'Dokumen';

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
                TextInput::make('type')
                    ->label('Jenis')
                    ->required(),
                TextInput::make('name')
                    ->label('Nama Berkas')
                    ->required(),
                TextInput::make('path')
                    ->label('Lokasi')
                    ->required(),
                TextInput::make('size')
                    ->label('Ukuran (byte)')
                    ->numeric(),
                TextInput::make('mime')
                    ->label('Tipe MIME'),
                DateTimePicker::make('uploaded_at')
                    ->label('Diunggah'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('uploaded_at', 'desc')
            ->columns([
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => strtoupper((string) $state))
                    ->searchable(),
                TextColumn::make('name')
                    ->label('Nama Berkas')
                    ->searchable()
                    ->weight('medium'),
                TextColumn::make('size')
                    ->label('Ukuran')
                    ->formatStateUsing(fn ($state): string => number_format(((int) $state) / 1024).' KB')
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('uploaded_at')
                    ->label('Diunggah')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('path')
                    ->label('Lokasi')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('mime')
                    ->label('Tipe MIME')
                    ->searchable()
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
                Action::make('preview')
                    ->label('Lihat')
                    ->url(fn (CustomerDocument $record): string => route('admin.customers.documents.file', [
                        'customer' => $this->getOwnerRecord()->getKey(),
                        'document' => $record->getKey(),
                    ]))
                    ->openUrlInNewTab()
                    ->visible(fn (): bool => auth()->user()?->can('cis.document.view') ?? false),
                Action::make('download')
                    ->label('Unduh')
                    ->url(fn (CustomerDocument $record): string => route('admin.customers.documents.file', [
                        'customer' => $this->getOwnerRecord()->getKey(),
                        'document' => $record->getKey(),
                        'download' => 1,
                    ]))
                    ->openUrlInNewTab()
                    ->visible(fn (): bool => auth()->user()?->can('cis.document.view') ?? false),
            ]);
    }
}
