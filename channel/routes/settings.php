<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'pin.setup'])->group(function () {
    Route::redirect('settings', 'settings/profile');
    Route::redirect('customer/profile', 'settings/profile');
    Route::redirect('customer/documents', 'settings/documents');
});

Route::middleware(['auth', 'verified', 'pin.setup'])->group(function () {
    Route::livewire('settings/profile', 'pages::customer.profile')->name('customer.profile');
    Route::livewire('settings/documents', 'pages::customer.documents')->name('customer.documents');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware([
            'password.confirm',
        ])
        ->name('security.edit');
});
