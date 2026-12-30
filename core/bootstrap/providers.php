<?php

return [
    App\Providers\AppServiceProvider::class,
    App\Providers\Filament\AdminPanelProvider::class,
    App\Modules\Cis\Providers\CisServiceProvider::class,
    App\Modules\Lns\Providers\LnsServiceProvider::class,
    App\Modules\Gls\Providers\GlsServiceProvider::class,
    App\Modules\Banking\Providers\BankingServiceProvider::class,
];
