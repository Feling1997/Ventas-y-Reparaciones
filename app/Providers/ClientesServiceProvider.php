<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use PDO;
use Ventas\Clientes\Application\ActualizarCliente;
use Ventas\Clientes\Application\BuscarClientePorId;
use Ventas\Clientes\Application\BuscarClientes;
use Ventas\Clientes\Application\CrearCliente;
use Ventas\Clientes\Application\EliminarCliente;
use Ventas\Clientes\Application\ListarClientes;
use Ventas\Clientes\Application\PuedeEliminarCliente;
use Ventas\Clientes\Application\ValidarClienteFacturaA;
use Ventas\Clientes\Domain\Repositorios\ClienteRepository;
use Ventas\Clientes\Infrastructure\MySQLClienteRepository;

/**
 * Enlaces de Clientes en el contenedor de Laravel (ARQ-006; antes RegistroClientes con el Container propio).
 */
final class ClientesServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ClienteRepository::class, fn ($app): ClienteRepository => new MySQLClienteRepository($app->make(PDO::class)));

        $this->app->bind(ListarClientes::class, fn ($app): ListarClientes => new ListarClientes($app->make(ClienteRepository::class)));

        $this->app->bind(BuscarClientePorId::class, fn ($app): BuscarClientePorId => new BuscarClientePorId($app->make(ClienteRepository::class)));

        $this->app->bind(BuscarClientes::class, fn ($app): BuscarClientes => new BuscarClientes($app->make(ClienteRepository::class)));

        $this->app->bind(CrearCliente::class, fn ($app): CrearCliente => new CrearCliente($app->make(ClienteRepository::class)));

        $this->app->bind(ActualizarCliente::class, fn ($app): ActualizarCliente => new ActualizarCliente($app->make(ClienteRepository::class)));

        $this->app->bind(EliminarCliente::class, fn ($app): EliminarCliente => new EliminarCliente($app->make(ClienteRepository::class)));

        $this->app->bind(PuedeEliminarCliente::class, fn ($app): PuedeEliminarCliente => new PuedeEliminarCliente($app->make(ClienteRepository::class)));

        $this->app->bind(ValidarClienteFacturaA::class, fn (): ValidarClienteFacturaA => new ValidarClienteFacturaA);
    }
}
