<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Navegacion;

/**
 * Menú lateral del layout Tailwind (UI-001). Conserva las mismas secciones, enlaces y permisos
 * que el layout AdminLTE actual; solo cambia la presentación.
 * 'spa' => true marca las pantallas ya migradas a Livewire: sus enlaces navegan sin recargar (DEC-2026-11-27-01).
 */
final class MenuNavegacion
{
    /**
     * @param callable(array<string, mixed>): bool $puedeVerAccion
     * @param callable(string): bool $estaActiva recibe el patrón 'match' de la acción
     * @return array{nombre: string, secciones: list<array{id: string, label: string, activa: bool, grupos: list<array{label: ?string, acciones: list<array{label: string, url: string, activa: bool, spa: bool}>}>}>}
     */
    public function construir(bool $esReparaciones, bool $esAdminInterno, callable $puedeVerAccion, callable $estaActiva): array
    {
        $definicion = $esReparaciones ? $this->menuReparaciones() : $this->menuVentas();

        if ($esAdminInterno) {
            $definicion[] = $this->menuAdministrador();
        }

        $secciones = [];

        foreach ($definicion as $seccion) {
            $grupos = $this->filtrarGrupos($seccion, $puedeVerAccion, $estaActiva);

            if ($grupos !== []) {
                $activa = false;

                foreach ($grupos as $grupo) {
                    foreach ($grupo['acciones'] as $accion) {
                        $activa = $activa || $accion['activa'];
                    }
                }

                $secciones[] = [
                    'id' => (string) $seccion['id'],
                    'label' => (string) $seccion['label'],
                    'activa' => $activa,
                    'grupos' => $grupos,
                ];
            }
        }

        $resultado = [
            'nombre' => $esReparaciones ? 'Reparaciones' : 'Ventas',
            'secciones' => $secciones,
        ];

        return $resultado;
    }

    /**
     * @param array<string, mixed> $seccion
     * @return list<array{label: ?string, acciones: list<array{label: string, url: string, activa: bool, spa: bool}>}>
     */
    private function filtrarGrupos(array $seccion, callable $puedeVerAccion, callable $estaActiva): array
    {
        $gruposOrigen = [];

        if (isset($seccion['actions'])) {
            $gruposOrigen[] = ['label' => null, 'actions' => $seccion['actions']];
        }

        foreach ($seccion['groups'] ?? [] as $grupo) {
            $gruposOrigen[] = $grupo;
        }

        $grupos = [];

        foreach ($gruposOrigen as $grupo) {
            $acciones = [];

            foreach ($grupo['actions'] as $accion) {
                if ($puedeVerAccion($accion)) {
                    $acciones[] = [
                        'label' => (string) $accion['label'],
                        'url' => (string) $accion['url'],
                        'activa' => $estaActiva((string) $accion['match']),
                        'spa' => (bool) ($accion['spa'] ?? false),
                    ];
                }
            }

            if ($acciones !== []) {
                $grupos[] = ['label' => $grupo['label'] ?? null, 'acciones' => $acciones];
            }
        }

        return $grupos;
    }

    /** @return list<array<string, mixed>> */
    private function menuVentas(): array
    {
        $menu = [
            [
                'id' => 'ventas',
                'label' => 'Ventas',
                'actions' => [
                    ['label' => 'Nueva venta', 'url' => url('/ventas/nueva'), 'match' => 'ventas/nueva*', 'permiso' => 'ventas.crear'],
                    ['label' => 'Consultar ventas', 'url' => route('ventas.consultar'), 'match' => 'ventas', 'permiso' => 'ventas.ver'],
                ],
            ],
            [
                'id' => 'clientes',
                'label' => 'Clientes',
                'actions' => [
                    ['label' => 'Ver clientes', 'url' => url('/clientes'), 'match' => 'clientes*', 'permiso' => 'clientes.ver', 'spa' => true],
                    ['label' => 'Nuevo cliente', 'url' => url('/clientes') . '?nuevo=1', 'match' => 'clientes/nuevo*', 'permiso' => 'clientes.crear', 'spa' => true],
                ],
            ],
            [
                'id' => 'productos',
                'label' => 'Productos',
                'actions' => [
                    ['label' => 'Ver productos', 'url' => url('/productos'), 'match' => 'productos*', 'permiso' => 'productos.ver'],
                    ['label' => 'Nuevo producto', 'url' => url('/productos') . '#nuevo', 'match' => 'productos/nuevo*', 'permiso' => 'productos.crear'],
                ],
            ],
            [
                'id' => 'stock',
                'label' => 'Stock',
                'actions' => [
                    ['label' => 'Ver stock', 'url' => url('/stock'), 'match' => 'stock*', 'permiso' => 'stock.ver'],
                    ['label' => 'Nuevo stock', 'url' => url('/stock') . '#nuevo', 'match' => 'stock/nuevo*', 'permiso' => 'stock.crear'],
                ],
            ],
            [
                'id' => 'cuentas-corrientes',
                'label' => 'Cuentas Corrientes',
                'actions' => [
                    ['label' => 'Ver cuentas', 'url' => url('/cuentas-corrientes'), 'match' => 'cuentas-corrientes', 'permiso' => 'cuentascorrientes.ver'],
                    ['label' => 'Recibos', 'url' => route('cuentas-corrientes.recibos'), 'match' => 'cuentas-corrientes/recibos*', 'permiso' => 'cuentascorrientes.ver', 'funcionalidad' => 'recibos'],
                ],
            ],
            [
                'id' => 'presupuestos',
                'label' => 'Presupuestos',
                'actions' => [
                    ['label' => 'Consultar presupuestos', 'url' => url('/presupuestos'), 'match' => 'presupuestos*', 'permiso' => 'presupuestos.ver'],
                ],
            ],
            [
                'id' => 'importar-exportar',
                'label' => 'Exportaciones',
                'actions' => [
                    ['label' => 'Centro de reportes', 'url' => url('/exportaciones'), 'match' => 'exportaciones*', 'permiso' => 'exportaciones.ver'],
                    ['label' => 'Importaciones', 'url' => url('/exportaciones'), 'match' => 'importaciones*', 'permiso' => 'importaciones.ver', 'funcionalidad' => ['importaciones', 'exportaciones']],
                ],
            ],
            [
                'id' => 'estadisticas',
                'label' => 'Estadísticas',
                'actions' => [
                    ['label' => 'Análisis comercial', 'url' => route('estadisticas.index'), 'match' => 'estadisticas*', 'permiso' => 'estadisticas.ver'],
                ],
            ],
            [
                'id' => 'configuracion',
                'label' => 'Configuración',
                'groups' => [
                    [
                        'label' => 'Negocio',
                        'actions' => [
                            ['label' => 'Funcionalidades', 'url' => route('configuracion.funcionalidades.index'), 'match' => 'configuracion/funcionalidades*', 'permiso' => null, 'solo_sistema' => true, 'spa' => true],
                            ['label' => 'Acceso', 'url' => route('configuracion.acceso.index'), 'match' => 'configuracion/acceso*', 'permiso' => null, 'solo_sistema' => true, 'acceso_local' => true, 'spa' => true],
                            ['label' => 'Usuarios', 'url' => url('/usuarios'), 'match' => 'usuarios*', 'permiso' => 'usuarios.ver'],
                            ['label' => 'Datos del negocio', 'url' => url('/configuracion/ventas'), 'match' => 'configuracion/ventas*', 'permiso' => 'configuracion.negocio'],
                            ['label' => 'Monedas', 'url' => url('/configuracion/monedas'), 'match' => 'configuracion/monedas*', 'permiso' => 'configuracion.monedas', 'spa' => true],
                        ],
                    ],
                ],
            ],
        ];

        return $menu;
    }

    /** @return list<array<string, mixed>> */
    private function menuReparaciones(): array
    {
        $menu = [
            [
                'id' => 'reparaciones',
                'label' => 'Reparaciones',
                'actions' => [
                    ['label' => 'Nueva reparacion', 'url' => url('/reparaciones') . '#nuevo', 'match' => 'reparaciones/nueva*', 'permiso' => 'reparaciones.crear'],
                    ['label' => 'Ver reparaciones', 'url' => url('/reparaciones'), 'match' => 'reparaciones*', 'permiso' => 'reparaciones.ver'],
                    ['label' => 'Pendientes', 'url' => url('/reparaciones?estado=PENDIENTE'), 'match' => 'reparaciones/pendientes*', 'permiso' => 'reparaciones.ver'],
                    ['label' => 'Terminadas', 'url' => url('/reparaciones?estado=ENTREGADO'), 'match' => 'reparaciones/terminadas*', 'permiso' => 'reparaciones.ver'],
                ],
            ],
            [
                'id' => 'configuracion-reparaciones',
                'label' => 'Configuracion',
                'groups' => [
                    [
                        'label' => 'Negocio',
                        'actions' => [
                            ['label' => 'Datos del negocio', 'url' => url('/reparaciones/configuracion'), 'match' => 'reparaciones/configuracion*', 'permiso' => 'reparaciones.configuracion'],
                        ],
                    ],
                ],
            ],
        ];

        return $menu;
    }

    /** @return array<string, mixed> */
    private function menuAdministrador(): array
    {
        $menu = [
            'id' => 'administrador',
            'label' => 'Administrador',
            'groups' => [
                [
                    'label' => 'Herramientas del sistema',
                    'actions' => [
                        ['label' => 'Diagnostico', 'url' => url('/sistema/diagnostico'), 'match' => 'sistema/diagnostico*', 'permiso' => 'configuracion.ver'],
                        ['label' => 'Backups', 'url' => url('/backups'), 'match' => 'backups*', 'permiso' => 'backups.ver'],
                    ],
                ],
            ],
        ];

        return $menu;
    }
}
