<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Ventas\Auth\UI\Http\Middleware\VerificarAutenticacionSistema;
use Ventas\Core\UI\Http\Middleware\VerificarSistemaInstalado;
use Ventas\Core\UI\Navegacion\ComposicionLayout;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoRutaSistema;
use Ventas\Permisos\UI\Http\Middleware\VerificarPermisoSistema;

/**
 * Composición de la UI por contexto (DEC-2026-11-26-03, DEC-2026-11-26-04 y DEC-2026-11-26-06; UI-002).
 *
 * Por cada contexto de src/<Contexto>/UI registra, con el mismo prefijo:
 * - las vistas de UI/Views: view('<prefijo>::vista');
 * - los componentes Livewire de UI/Livewire (namespace Ventas\<Contexto>\UI\Livewire): <livewire:<prefijo>::componente />;
 * - las rutas de UI/rutas.php, si existe, dentro del grupo web (allí se usa Route::livewire).
 *   Si el contexto pertenece a Ventas o a Reparaciones (config/sistemas.php), sus rutas llevan además
 *   VerificarSistemaInstalado: responden 404 cuando ese sistema no está instalado (ARQ-010).
 * La UI compartida (layout y componentes anónimos <x-...>) vive en src/Core/UI con el prefijo core::.
 * Los middleware de sesión y permisos se vuelven a aplicar en cada acción Livewire (middleware persistente),
 * así una acción respeta el mismo permiso que la ruta donde se cargó el componente.
 */
final class UiServiceProvider extends ServiceProvider
{
    /** @var array<string, string> prefijo => carpeta del contexto dentro de src/ */
    public const CONTEXTOS = [
        'core' => 'Core',
        'sistema' => 'Sistema',
        'instalacion' => 'Instalacion',
        'backups' => 'Backups',
        'estadisticas' => 'Estadisticas',
        'exportaciones' => 'Exportaciones',
        'inicio' => 'Inicio',
        'contactos' => 'Contactos',
        'usuarios' => 'Usuarios',
        'auth' => 'Auth',
        'configuracion' => 'Configuracion',
        'monedas' => 'Monedas',
        'clientes' => 'Clientes',
        'presupuestos' => 'Presupuestos',
        'cuentas-corrientes' => 'CuentasCorrientes',
        'stock' => 'Stock',
        'productos' => 'Productos',
        'reparaciones' => 'Reparaciones',
        'ventas' => 'Ventas',
    ];

    public function boot(): void
    {
        $sistemaDeContexto = [];

        foreach ((array) config('sistemas.contextos', []) as $sistema => $carpetas) {
            foreach ((array) $carpetas as $carpetaSistema) {
                $sistemaDeContexto[(string) $carpetaSistema] = (string) $sistema;
            }
        }

        foreach (self::CONTEXTOS as $prefijo => $carpeta) {
            $ui = base_path('src/' . $carpeta . '/UI');
            $this->loadViewsFrom($ui . '/Views', $prefijo);
            Livewire::addNamespace(
                $prefijo,
                classNamespace: 'Ventas\\' . $carpeta . '\\UI\\Livewire',
                classPath: $ui . '/Livewire',
                classViewPath: $ui . '/Views/livewire'
            );

            if (is_file($ui . '/rutas.php') && ! $this->app->routesAreCached()) {
                $middleware = isset($sistemaDeContexto[$carpeta])
                    ? ['web', VerificarSistemaInstalado::class . ':' . $sistemaDeContexto[$carpeta]]
                    : ['web'];
                Route::middleware($middleware)->group($ui . '/rutas.php');
            }
        }

        Blade::anonymousComponentPath(base_path('src/Core/UI/Views/components'));

        View::composer('core::layouts.base', ComposicionLayout::class);

        Livewire::addPersistentMiddleware([
            VerificarAutenticacionSistema::class,
            VerificarPermisoSistema::class,
            VerificarPermisoRutaSistema::class,
            VerificarSistemaInstalado::class,
        ]);
    }
}
