<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Ventas\Auth\Application\CerrarSesionAuth;
use Ventas\Auth\Application\IniciarSesionAuth;
use Ventas\Auth\Application\ObtenerSesionActual;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Auth\Infrastructure\SesionPhpAuthRepository;

/**
 * Enlaces de Auth en el contenedor de Laravel (ARQ-006; antes RegistroAuth con el Container propio).
 */
final class AuthServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SesionAuthRepository::class, fn (): SesionAuthRepository => new SesionPhpAuthRepository());

        $this->app->bind(ObtenerSesionActual::class, fn ($app): ObtenerSesionActual => new ObtenerSesionActual($app->make(SesionAuthRepository::class)));

        $this->app->bind(IniciarSesionAuth::class, fn ($app): IniciarSesionAuth => new IniciarSesionAuth($app->make(SesionAuthRepository::class)));

        $this->app->bind(CerrarSesionAuth::class, fn ($app): CerrarSesionAuth => new CerrarSesionAuth($app->make(SesionAuthRepository::class)));
    }
}
