<?php

declare(strict_types=1);

namespace Ventas\Auth\Infrastructure;

use PDO;
use Ventas\Auth\Application\AutenticarUsuario;
use Ventas\Auth\Application\CerrarSesionAuth;
use Ventas\Auth\Application\IniciarSesionAuth;
use Ventas\Auth\Application\ObtenerSesionActual;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Core\Infrastructure\Config\DatabaseConfig;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\Infrastructure\Persistence\Mysql\PdoConnectionFactory;
use Ventas\Usuarios\Domain\Repositorios\UsuarioLegacyRepository;
use Ventas\Usuarios\Infrastructure\MySQLUsuarioRepository;

final class RegistroAuth
{
    public static function registrar(Container $container): void
    {
        if (!$container->has(DatabaseConfig::class)) {
            $container->singleton(DatabaseConfig::class, fn (): DatabaseConfig => new DatabaseConfig());
        }

        if (!$container->has(PdoConnectionFactory::class)) {
            $container->singleton(PdoConnectionFactory::class, fn (Container $container): PdoConnectionFactory => new PdoConnectionFactory($container->get(DatabaseConfig::class)));
        }

        if (!$container->has(PDO::class)) {
            $container->singleton(PDO::class, fn (Container $container): PDO => $container->get(PdoConnectionFactory::class)->create());
        }

        if (!$container->has(UsuarioLegacyRepository::class)) {
            $container->singleton(UsuarioLegacyRepository::class, fn (Container $container): UsuarioLegacyRepository => new MySQLUsuarioRepository($container->get(PDO::class)));
        }

        $container->singleton(SesionAuthRepository::class, fn (): SesionAuthRepository => new SesionPhpAuthRepository());

        $container->bind(AutenticarUsuario::class, fn (Container $container): AutenticarUsuario => new AutenticarUsuario($container->get(UsuarioLegacyRepository::class), $container->get(SesionAuthRepository::class)));

        $container->bind(ObtenerSesionActual::class, fn (Container $container): ObtenerSesionActual => new ObtenerSesionActual($container->get(SesionAuthRepository::class)));

        $container->bind(IniciarSesionAuth::class, fn (Container $container): IniciarSesionAuth => new IniciarSesionAuth($container->get(SesionAuthRepository::class)));

        $container->bind(CerrarSesionAuth::class, fn (Container $container): CerrarSesionAuth => new CerrarSesionAuth($container->get(SesionAuthRepository::class)));

    }
}
