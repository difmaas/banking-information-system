<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Modules\Banking\Services\BankingService;
use App\Modules\Cis\Services\CisService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use RuntimeException;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('verify_kyc')
                ->label('Verifikasi KYC')
                ->visible(fn (): bool => auth()->user()?->can('cis.kyc') ?? false)
                ->fillForm(fn (): array => [
                    'identity_ok' => (bool) $this->record->kyc_identity_ok,
                    'address_ok' => (bool) $this->record->kyc_address_ok,
                    'documents_ok' => (bool) $this->record->kyc_documents_ok,
                    'notes' => $this->record->kyc_notes,
                ])
                ->form([
                    Toggle::make('identity_ok')->label('Identitas sesuai'),
                    Toggle::make('address_ok')->label('Domisili sesuai'),
                    Toggle::make('documents_ok')->label('Dokumen lengkap'),
                    Textarea::make('notes')->label('Catatan KYC')->rows(3),
                ])
                ->action(function (array $data): void {
                    app(CisService::class)->verifyKyc((int) $this->record->channel_user_id, $data, auth()->id());
                    $this->record->refresh();

                    Notification::make()->success()->title('Verifikasi KYC tersimpan.')->send();
                }),
            Action::make('screen_aml')
                ->label('Skrining AML')
                ->visible(fn (): bool => auth()->user()?->can('cis.kyc') ?? false)
                ->fillForm(fn (): array => [
                    'pep' => (bool) $this->record->kyc_pep,
                    'sanctions' => (bool) $this->record->kyc_sanctions,
                    'risk_level' => $this->record->kyc_risk_level ?? 'Sedang',
                    'notes' => $this->record->aml_notes,
                ])
                ->form([
                    Toggle::make('pep')->label('Terkait PEP'),
                    Toggle::make('sanctions')->label('Terdampak sanksi'),
                    Select::make('risk_level')
                        ->label('Level Risiko')
                        ->options(['Rendah' => 'Rendah', 'Sedang' => 'Sedang', 'Tinggi' => 'Tinggi'])
                        ->required(),
                    Textarea::make('notes')->label('Catatan AML')->rows(3),
                ])
                ->action(function (array $data): void {
                    app(CisService::class)->screenAml((int) $this->record->channel_user_id, $data, auth()->id());
                    $this->record->refresh();

                    Notification::make()->success()->title('Skrining AML tersimpan.')->send();
                }),
            Action::make('topup_account')
                ->label('Top Up Rekening')
                ->visible(fn (): bool => (auth()->user()?->can('lns.payment') || auth()->user()?->can('gls.manage')) ?? false)
                ->form([
                    TextInput::make('amount')
                        ->label('Nominal Top Up')
                        ->numeric()
                        ->required()
                        ->minValue(1),
                    TextInput::make('description')
                        ->label('Catatan')
                        ->maxLength(255)
                        ->placeholder('Setoran dana ke rekening nasabah'),
                ])
                ->action(function (array $data): void {
                    try {
                        $banking = app(BankingService::class);
                        $account = $banking->ensureCustomerAccount($this->record);
                        $transfer = $banking->topUp(
                            $account,
                            (float) $data['amount'],
                            (string) ($data['description'] ?? ''),
                            auth()->id(),
                        );
                        $this->record->refresh();

                        Notification::make()
                            ->success()
                            ->title('Saldo rekening ditambahkan.')
                            ->body('Saldo saat ini Rp '.number_format((float) ($transfer->customer_balance_after ?? 0), 2, ',', '.').'.')
                            ->send();
                    } catch (RuntimeException $exception) {
                        Notification::make()->danger()->title('Top up gagal')->body($exception->getMessage())->send();
                    }
                }),
            EditAction::make(),
        ];
    }
}
