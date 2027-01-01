<?php

use App\Http\Controllers\Admin\DocumentFileController;
use Filament\Http\Middleware\Authenticate;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::middleware([Authenticate::class, 'permission:cis.document.view'])
    ->get('/admin/customers/{customer}/documents/{document}/file', [DocumentFileController::class, 'show'])
    ->name('admin.customers.documents.file');
