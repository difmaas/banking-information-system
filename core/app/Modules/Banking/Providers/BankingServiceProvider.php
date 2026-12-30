<?php

namespace App\Modules\Banking\Providers;

use App\Modules\Banking\Services\BankingService;
use Illuminate\Support\ServiceProvider;

class BankingServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(BankingService::class);
    }
}
