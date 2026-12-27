<?php

namespace App\Filament\Resources\Loans\Pages;

use App\Filament\Resources\Loans\LoanResource;
use App\Modules\Lns\Services\LnsService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewLoan extends ViewRecord
{
    protected static string $resource = LoanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            Action::make('restructure')
                ->label('Restrukturisasi')
                ->visible(fn (): bool => ($this->record->status ?? null) === 'Aktif'
                    && (auth()->user()?->can('lns.restructure') ?? false))
                ->form([
                    Select::make('type')
                        ->options([
                            'Reschedule' => 'Reschedule',
                            'Reconditioning' => 'Reconditioning',
                            'Restructuring' => 'Restructuring',
                        ])
                        ->default('Reschedule')
                        ->required(),
                    TextInput::make('new_tenor_months')
                        ->label('Tenor Baru (bulan)')
                        ->numeric()
                        ->required(),
                    TextInput::make('new_interest_rate')
                        ->label('Suku Bunga Baru (%)')
                        ->numeric()
                        ->required(),
                    Textarea::make('reason')
                        ->label('Alasan')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    app(LnsService::class)->restructure($this->record->id, $data, auth()->id());

                    $this->refreshFormData(['status']);
                    Notification::make()->success()->title('Restrukturisasi tercatat.')->send();
                }),
            Action::make('write_off')
                ->label('Hapus Piutang')
                ->color('danger')
                ->visible(fn (): bool => ($this->record->status ?? null) === 'Aktif'
                    && (auth()->user()?->can('lns.write_off') ?? false))
                ->form([
                    Textarea::make('reason')
                        ->label('Alasan penghapusan')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    app(LnsService::class)->writeOff($this->record->id, (string) $data['reason'], auth()->id());

                    $this->refreshFormData(['status']);
                    Notification::make()->success()->title('Piutang dihapuskan.')->send();
                }),
        ];
    }
}
