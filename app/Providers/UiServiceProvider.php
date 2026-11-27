<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Ventas\Core\UI\Livewire\AvisoGlobal;
use Ventas\Core\UI\Navegacion\ComposicionLayout;
use Ventas\Monedas\UI\Livewire\EditarNombreMoneda;
use Ventas\Sistema\UI\Livewire\PruebaLivewire;

/**
 * Composición de la UI por contexto (DEC-2026-11-26-03 y DEC-2026-11-26-06).
 * Cada contexto publica sus vistas desde src/<Contexto>/UI/Views con su propio prefijo: view('<prefijo>::vista').
 * La UI compartida (layout y componentes anónimos <x-...>) vive en src/Core/UI/Views con el prefijo core::.
 * Los componentes Livewire viven en src/<Contexto>/UI/Livewire (DEC-2026-11-26-04) y se registran con alias '<prefijo>.<componente>'.
 */
final class UiServiceProvider extends ServiceProvider
{
    /** @var array<string, string> prefijo de vistas => carpeta del contexto dentro de src/ */
    private const CONTEXTOS = [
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
        foreach (self::CONTEXTOS as $prefijo => $carpeta) {
            $this->loadViewsFrom(base_path('src/' . $carpeta . '/UI/Views'), $prefijo);
        }

        Blade::anonymousComponentPath(base_path('src/Core/UI/Views/components'));

        Livewire::component('sistema.prueba-livewire', PruebaLivewire::class);
        Livewire::component('core.aviso-global', AvisoGlobal::class);
        Livewire::component('monedas.editar-nombre-moneda', EditarNombreMoneda::class);

        View::composer('core::layouts.base', ComposicionLayout::class);
    }
}
