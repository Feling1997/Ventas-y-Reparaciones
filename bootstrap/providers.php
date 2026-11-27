<?php

use App\Providers\AppServiceProvider;
use App\Providers\CoreServiceProvider;
use App\Providers\ReparacionesServiceProvider;
use App\Providers\SistemaVentasServiceProvider;

return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    ReparacionesServiceProvider::class,
    SistemaVentasServiceProvider::class,
    App\Providers\BackupsServiceProvider::class,
    App\Providers\InicioServiceProvider::class,
    App\Providers\UiServiceProvider::class,
];
