<?php

declare(strict_types=1);

namespace App\Providers;

use Ventas\Core\Domain\Valores\SistemasInstalados;
use Illuminate\Support\ServiceProvider;
use Ventas\Instalacion\Domain\Repositorios\EntornoInstalacion;
use Ventas\Instalacion\Infrastructure\LaravelEntornoInstalacion;
use Ventas\Sistema\Domain\Repositorios\EntornoSistema;
use Ventas\Sistema\Infrastructure\LaravelEntornoSistema;
use Ventas\Contactos\Application\ActualizarContacto;
use Ventas\Contactos\Application\AutocompletarContactos;
use Ventas\Contactos\Application\BuscarContacto;
use Ventas\Contactos\Application\BuscarContactoPorDocumento;
use Ventas\Contactos\Application\BuscarContactoPorTelefono;
use Ventas\Contactos\Application\CrearContacto;
use Ventas\Contactos\Application\DesactivarContacto;
use Ventas\Contactos\Domain\Repositorios\ContactoRepository;
use Ventas\Contactos\Infrastructure\Repositories\EloquentContactoRepository;
use Ventas\Permisos\Application\ActivarPermisoRol;
use Ventas\Permisos\Application\QuitarPermisoRol;
use Ventas\Permisos\Application\VerificarPermisoSistema;
use Ventas\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Permisos\Infrastructure\Repositories\EloquentPermisoRepository;
use Ventas\Roles\Application\DesactivarRol;
use Ventas\Roles\Application\GuardarRol;
use Ventas\Roles\Domain\Repositorios\RolRepository;
use Ventas\Roles\Infrastructure\Repositories\EloquentRolRepository;
use Ventas\Usuarios\Application\DesactivarUsuarioCore;
use Ventas\Usuarios\Application\GuardarUsuarioCore;
use Ventas\Usuarios\Application\InicializarRbacSistema;
use Ventas\Usuarios\Application\ListarPanelUsuarios;
use Ventas\Usuarios\Application\SincronizarUsuarioLegacy;
use Ventas\Usuarios\Application\VerificarUsuarioSistema;
use Ventas\Auth\Application\AutenticarUsuario;
use Ventas\Auth\Application\IniciarAccesoAdministrativo;
use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Usuarios\Domain\Repositorios\UsuarioRepository;
use Ventas\Usuarios\Domain\Repositorios\UsuarioSistemaRepository;
use Ventas\Usuarios\Infrastructure\Repositories\PdoUsuarioSistemaRepository;
use Ventas\Usuarios\Infrastructure\Repositories\EloquentUsuarioCoreRepository;
use Ventas\Usuarios\Domain\Repositorios\TemaUsuarioRepository;
use Ventas\Usuarios\Infrastructure\Repositories\EloquentTemaUsuarioRepository;

final class CoreServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        /*
         * Core define los modulos compartidos:
         * Usuarios, Roles, Permisos, Sesiones, Configuraciones, Contactos,
         * Preferencias y Auditoria.
         *
         * Una sola base para todo (ARQ-010, DEC-2026-11-30-02): sistema_core y sistema_reparaciones
         * son nombres de conexión que apuntan a la misma base que DB_DATABASE.
         * Ventas y Reparaciones se instalan por separado con SISTEMAS_INSTALADOS (config/sistemas.php).
         */
        $this->configurarConexionSistemaCore();
        $this->app->singleton(SistemasInstalados::class, static fn (): SistemasInstalados => new SistemasInstalados((array) config('sistemas.instalados', [])));
        $this->app->bind(ContactoRepository::class, EloquentContactoRepository::class);
        $this->app->bind(BuscarContacto::class);
        $this->app->bind(BuscarContactoPorDocumento::class);
        $this->app->bind(BuscarContactoPorTelefono::class);
        $this->app->bind(AutocompletarContactos::class);
        $this->app->bind(CrearContacto::class);
        $this->app->bind(ActualizarContacto::class);
        $this->app->bind(DesactivarContacto::class);
        $this->app->bind(RolRepository::class, EloquentRolRepository::class);
        $this->app->bind(PermisoRepository::class, EloquentPermisoRepository::class);
        $this->app->bind(UsuarioRepository::class, EloquentUsuarioCoreRepository::class);
        // ARQ-005: contrato de Usuarios para la cuenta «sistema» (usa la conexión PDO de Ventas).
        $this->app->bind(UsuarioSistemaRepository::class, fn ($app): UsuarioSistemaRepository => new PdoUsuarioSistemaRepository($app->make(\PDO::class)));
        $this->app->bind(TemaUsuarioRepository::class, EloquentTemaUsuarioRepository::class);
        $this->app->bind(InicializarRbacSistema::class);
        $this->app->bind(ListarPanelUsuarios::class);
        $this->app->bind(GuardarUsuarioCore::class);
        $this->app->bind(DesactivarUsuarioCore::class);
        $this->app->bind(GuardarRol::class);
        $this->app->bind(DesactivarRol::class);
        $this->app->bind(ActivarPermisoRol::class);
        $this->app->bind(QuitarPermisoRol::class);
        $this->app->bind(VerificarPermisoSistema::class);
        $this->app->bind(SincronizarUsuarioLegacy::class);
        $this->app->bind(VerificarUsuarioSistema::class);
        // ARQ-004: puertos de Instalación y Sistema (diagnóstico).
        $this->app->bind(EntornoInstalacion::class, LaravelEntornoInstalacion::class);
        $this->app->bind(EntornoSistema::class, LaravelEntornoSistema::class);
        $this->app->bind(AutenticarUsuario::class, function ($aplicacion): AutenticarUsuario {
            return new AutenticarUsuario(
                $aplicacion->make(UsuarioRepository::class),
                $aplicacion->make(SesionAuthRepository::class)
            );
        });
        $this->app->bind(IniciarAccesoAdministrativo::class, function ($aplicacion): IniciarAccesoAdministrativo {
            return new IniciarAccesoAdministrativo(
                $aplicacion->make(UsuarioRepository::class),
                $aplicacion->make(SesionAuthRepository::class)
            );
        });
    }

    private function configurarConexionSistemaCore(): void
    {
        $conexion = config('database.connections.mysql', []);
        $conexion['database'] = env('CORE_DB_DATABASE', env('DB_DATABASE', 'sistema_ventas'));
        $conexion['username'] = env('CORE_DB_USERNAME', env('DB_USERNAME', 'root'));
        $conexion['password'] = env('CORE_DB_PASSWORD', env('DB_PASSWORD', ''));
        $conexion['host'] = env('CORE_DB_HOST', env('DB_HOST', '127.0.0.1'));
        $conexion['port'] = env('CORE_DB_PORT', env('DB_PORT', '3306'));

        config(['database.connections.sistema_core' => $conexion]);
    }
}
