<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Core\Infrastructure\Config\DatabaseConfig;
use Ventas\Core\Infrastructure\Persistence\Mysql\PdoConnectionFactory;

/**
 * Conexión PDO compartida por los contextos de Ventas (ARQ-006).
 * Antes la repetía cada clase Registro* dentro del Container propio; ahora cada contexto
 * tiene su provider (AuthServiceProvider, ClientesServiceProvider, ...) en bootstrap/providers.php.
 */
final class SistemaVentasServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(DatabaseConfig::class, fn (): DatabaseConfig => new DatabaseConfig());
        $this->app->singleton(PdoConnectionFactory::class, fn ($app): PdoConnectionFactory => new PdoConnectionFactory($app->make(DatabaseConfig::class)));
        $this->app->singleton(PDO::class, fn ($app): PDO => $app->make(PdoConnectionFactory::class)->create());
    }
}
