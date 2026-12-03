<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Ventas\Impresoras\Application\ListarImpresoras;
use Ventas\Impresoras\Domain\Repositorios\ImpresoraRepository;
use Ventas\Impresoras\Infrastructure\PowerShellImpresoraRepository;

/**
 * Enlaces de Impresoras en el contenedor de Laravel (ARQ-006; antes RegistroImpresoras con el Container propio).
 */
final class ImpresorasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ImpresoraRepository::class, fn (): ImpresoraRepository => new PowerShellImpresoraRepository());

        $this->app->bind(ListarImpresoras::class, fn ($app): ListarImpresoras => new ListarImpresoras($app->make(ImpresoraRepository::class)));
    }
}
