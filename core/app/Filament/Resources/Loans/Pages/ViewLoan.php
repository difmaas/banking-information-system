<?php

namespace App\Filament\Resources\Loans\Pages;

use App\Filament\Resources\Loans\LoanResource;
use App\Modules\Lns\Models\LoanRestructureRequest;
use App\Modules\Lns\Models\LoanWriteOffRequest;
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
            Action::make('request_restructure')
                ->label('Ajukan Restrukturisasi')
                ->visible(fn (): bool => ($this->record->status ?? null) === 'Aktif'
                    && (auth()->user()?->can('lns.restructure') ?? false)
                    && $this->pendingRestructureRequest() === null)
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
                    app(LnsService::class)->requestRestructure($this->record->id, $data, auth()->id());
                    $this->record->refresh();
                    Notification::make()->success()->title('Pengajuan restrukturisasi dikirim untuk persetujuan.')->send();
                }),
            Action::make('approve_restructure')
                ->label('Setujui Restrukturisasi')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->canReviewRestructure())
                ->action(function (): void {
                    $pending = $this->pendingRestructureRequest();

                    if ($pending === null) {
                        Notification::make()->warning()->title('Tidak ada pengajuan restrukturisasi yang menunggu.')->send();

                        return;
                    }

                    app(LnsService::class)->approveRestructure($pending->id, auth()->id());
                    $this->record->refresh();
                    Notification::make()->success()->title('Restrukturisasi disetujui.')->send();
                }),
            Action::make('reject_restructure')
                ->label('Tolak Restrukturisasi')
                ->color('danger')
                ->visible(fn (): bool => $this->canReviewRestructure())
                ->form([
                    Textarea::make('reason')
                        ->label('Alasan penolakan')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $pending = $this->pendingRestructureRequest();

                    if ($pending === null) {
                        Notification::make()->warning()->title('Tidak ada pengajuan restrukturisasi yang menunggu.')->send();

                        return;
                    }

                    app(LnsService::class)->rejectRestructure($pending->id, (string) $data['reason'], auth()->id());
                    $this->record->refresh();
                    Notification::make()->success()->title('Pengajuan restrukturisasi ditolak.')->send();
                }),
            Action::make('request_write_off')
                ->label('Ajukan Hapus Buku')
                ->color('danger')
                ->visible(fn (): bool => ($this->record->status ?? null) === 'Aktif'
                    && (auth()->user()?->can('lns.write_off') ?? false)
                    && $this->pendingWriteOffRequest() === null)
                ->disabled(fn (): bool => ($this->record->collectibility ?? null) !== 'Macet')
                ->form([
                    Textarea::make('reason')
                        ->label('Alasan penghapusan')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    app(LnsService::class)->requestWriteOff($this->record->id, (string) $data['reason'], auth()->id());
                    $this->record->refresh();
                    Notification::make()->success()->title('Pengajuan hapus buku dikirim untuk persetujuan.')->send();
                }),
            Action::make('approve_write_off')
                ->label('Setujui Hapus Buku')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->canReviewWriteOff())
                ->action(function (): void {
                    $pending = $this->pendingWriteOffRequest();

                    if ($pending === null) {
                        Notification::make()->warning()->title('Tidak ada pengajuan hapus buku yang menunggu.')->send();

                        return;
                    }

                    app(LnsService::class)->approveWriteOff($pending->id, auth()->id());
                    $this->record->refresh();
                    Notification::make()->success()->title('Piutang dihapuskan.')->send();
                }),
            Action::make('reject_write_off')
                ->label('Tolak Hapus Buku')
                ->color('gray')
                ->visible(fn (): bool => $this->canReviewWriteOff())
                ->form([
                    Textarea::make('reason')
                        ->label('Alasan penolakan')
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $pending = $this->pendingWriteOffRequest();

                    if ($pending === null) {
                        Notification::make()->warning()->title('Tidak ada pengajuan hapus buku yang menunggu.')->send();

                        return;
                    }

                    app(LnsService::class)->rejectWriteOff($pending->id, (string) $data['reason'], auth()->id());
                    $this->record->refresh();
                    Notification::make()->success()->title('Pengajuan hapus buku ditolak.')->send();
                }),
        ];
    }

    private function pendingRestructureRequest(): ?LoanRestructureRequest
    {
        return $this->record->restructureRequests()
            ->where('status', 'Menunggu')
            ->latest('id')
            ->first();
    }

    private function pendingWriteOffRequest(): ?LoanWriteOffRequest
    {
        return $this->record->writeOffRequests()
            ->where('status', 'Menunggu')
            ->latest('id')
            ->first();
    }

    private function canReviewRestructure(): bool
    {
        $pending = $this->pendingRestructureRequest();

        return $pending !== null
            && (int) $pending->requested_by !== (int) auth()->id()
            && (auth()->user()?->can('lns.restructure') ?? false);
    }

    private function canReviewWriteOff(): bool
    {
        $pending = $this->pendingWriteOffRequest();

        return $pending !== null
            && (int) $pending->requested_by !== (int) auth()->id()
            && (auth()->user()?->can('lns.write_off') ?? false);
    }
}
