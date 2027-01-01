<?php

use App\Http\Controllers\Web\LoginOtpController;
use App\Http\Controllers\Web\PasswordResetOtpController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

Route::middleware('guest:web')->group(function () {
    Route::post('login', [LoginOtpController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
    Route::get('login/otp', [LoginOtpController::class, 'show'])->name('login.otp.show');
    Route::post('login/otp', [LoginOtpController::class, 'verify'])
        ->middleware('throttle:10,1')
        ->name('login.otp.verify');
    Route::post('login/otp/resend', [LoginOtpController::class, 'resend'])
        ->middleware('throttle:3,1')
        ->name('login.otp.resend');

    Route::get('forgot-password', [PasswordResetOtpController::class, 'showRequest'])->name('password.request');
    Route::post('forgot-password', [PasswordResetOtpController::class, 'sendOtp'])
        ->middleware('throttle:3,1')
        ->name('password.email');
    Route::get('reset-password', [PasswordResetOtpController::class, 'showReset'])->name('password.reset.otp');
    Route::post('reset-password', [PasswordResetOtpController::class, 'reset'])
        ->middleware('throttle:5,1')
        ->name('password.update');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::customer.dashboard')->name('dashboard');

    Route::livewire('customer/account', 'pages::customer.account')->name('customer.account');
    Route::livewire('customer/credit-history', 'pages::customer.credit-history')->name('customer.credit-history');
    Route::livewire('customer/loans', 'pages::customer.loans')->name('customer.loans');
    Route::livewire('customer/loans/create', 'pages::customer.loan-application')->name('customer.loans.create');
    Route::livewire('customer/installments', 'pages::customer.installments')->name('customer.installments');
    Route::livewire('customer/payments', 'pages::customer.payments')->name('customer.payments');
    Route::livewire('customer/payments/receipt', 'pages::customer.payment-receipt')->name('customer.payments.receipt');
});

require __DIR__.'/settings.php';
