<?php

use App\Providers\AppServiceProvider;
use App\Providers\CoreServiceProvider;
use App\Providers\ReparacionesServiceProvider;
use App\Providers\SistemaVentasServiceProvider;

// ARQ-006: el orden de los providers de contexto es el mismo en que se cargaban las clases Registro*
// (Ventas no pisa lo que ya enlazaron ListasPrecios, Productos y Stock).
return [
    AppServiceProvider::class,
    CoreServiceProvider::class,
    ReparacionesServiceProvider::class,
    SistemaVentasServiceProvider::class,
    App\Providers\AuthServiceProvider::class,
    App\Providers\ListasPreciosServiceProvider::class,
    App\Providers\MonedasServiceProvider::class,
    App\Providers\ClientesServiceProvider::class,
    App\Providers\ProductosServiceProvider::class,
    App\Providers\StockServiceProvider::class,
    App\Providers\VentasServiceProvider::class,
    App\Providers\ConfiguracionServiceProvider::class,
    App\Providers\BackupsServiceProvider::class,
    App\Providers\PresupuestosServiceProvider::class,
    App\Providers\CuentasCorrientesServiceProvider::class,
    App\Providers\ImportacionServiceProvider::class,
    App\Providers\ExportacionesServiceProvider::class,
    App\Providers\EstadisticasServiceProvider::class,
    App\Providers\ImpresorasServiceProvider::class,
    App\Providers\UnidadesMedidaServiceProvider::class,
    App\Providers\InicioServiceProvider::class,
    App\Providers\UiServiceProvider::class,
];
