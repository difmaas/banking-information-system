<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CreditHistoryController;
use App\Http\Controllers\Api\V1\DocumentController;
use App\Http\Controllers\Api\V1\InstallmentController;
use App\Http\Controllers\Api\V1\LoanController;
use App\Http\Controllers\Api\V1\LoanPaymentController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PasswordResetController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\ProfileController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/health', fn () => response()->json([
        'status' => 'ok',
        'service' => 'channel',
    ]))->name('api.health');

    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
        Route::post('/login/otp/verify', [AuthController::class, 'verifyLoginOtp'])->middleware('throttle:10,1');
        Route::post('/login/otp/resend', [AuthController::class, 'resendLoginOtp'])->middleware('throttle:3,1');
        Route::post('/password/forgot', [PasswordResetController::class, 'forgot'])->middleware('throttle:3,1');
        Route::post('/password/reset', [PasswordResetController::class, 'reset'])->middleware('throttle:5,1');
        Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
    });

    Route::middleware(['auth:sanctum', 'throttle:120,1', 'idempotency'])->group(function () {
        Route::prefix('auth')->group(function () {
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/me', [AuthController::class, 'me']);
        });

        Route::prefix('me')->group(function () {
            Route::get('/profile', [ProfileController::class, 'show']);
            Route::put('/profile', [ProfileController::class, 'update']);

            Route::get('/documents', [DocumentController::class, 'index']);
            Route::get('/documents/requirements', [DocumentController::class, 'requirements']);
            Route::post('/documents', [DocumentController::class, 'store']);

            Route::get('/credit-history', [CreditHistoryController::class, 'index']);
            Route::get('/notifications', [NotificationController::class, 'index']);
            Route::get('/account', [AccountController::class, 'show']);
        });

        Route::get('/products', [ProductController::class, 'index']);

        Route::prefix('loans')->group(function () {
            Route::get('/', [LoanController::class, 'index']);
            Route::post('/', [LoanController::class, 'store']);
            Route::get('/{loan}', [LoanController::class, 'show'])->whereNumber('loan');
            Route::get('/{loan}/installments', [InstallmentController::class, 'index'])->whereNumber('loan');
            Route::get('/{loan}/payments', [PaymentController::class, 'index'])->whereNumber('loan');
            Route::get('/{loan}/payoff-quote', [LoanPaymentController::class, 'payoffQuote'])->whereNumber('loan');
            Route::post('/{loan}/payments/otp', [LoanPaymentController::class, 'requestPaymentOtp'])->whereNumber('loan');
            Route::post('/{loan}/payments', [LoanPaymentController::class, 'store'])->whereNumber('loan');
            Route::post('/{loan}/payoff/otp', [LoanPaymentController::class, 'requestPayoffOtp'])->whereNumber('loan');
            Route::post('/{loan}/payoff', [LoanPaymentController::class, 'payoff'])->whereNumber('loan');
        });
    });
});
