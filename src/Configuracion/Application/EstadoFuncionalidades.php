<?php

declare(strict_types=1);

namespace Ventas\Configuracion\Application;

use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;

final class EstadoFuncionalidades
{
    /** @var array<string, array{etiqueta: string, clave: string, padre: string|null}> */
    private const FUNCIONALIDADES = [
        'productos' => ['etiqueta' => 'Productos', 'clave' => 'modulo_productos_habilitado', 'padre' => null],
        'stock' => ['etiqueta' => 'Stock', 'clave' => 'modulo_stock_habilitado', 'padre' => null],
        'stock_general' => ['etiqueta' => 'Stock General', 'clave' => 'stock_general_habilitado', 'padre' => 'stock'],
        'ventas' => ['etiqueta' => 'Ventas', 'clave' => 'modulo_ventas_habilitado', 'padre' => null],
        'presupuestos' => ['etiqueta' => 'Presupuestos', 'clave' => 'modulo_presupuestos_habilitado', 'padre' => null],
        'clientes' => ['etiqueta' => 'Clientes', 'clave' => 'modulo_clientes_habilitado', 'padre' => null],
        'cuentascorrientes' => ['etiqueta' => 'Cuentas Corrientes', 'clave' => 'modulo_cuentascorrientes_habilitado', 'padre' => null],
        'recibos' => ['etiqueta' => 'Recibos', 'clave' => 'funcionalidad_recibos_habilitada', 'padre' => 'cuentascorrientes'],
        'listasprecios' => ['etiqueta' => 'Listas de precios', 'clave' => 'funcionalidad_listas_precios_habilitada', 'padre' => 'productos'],
        'importaciones' => ['etiqueta' => 'Importaciones', 'clave' => 'modulo_importaciones_habilitado', 'padre' => null],
        'exportaciones' => ['etiqueta' => 'Exportaciones', 'clave' => 'modulo_exportaciones_habilitado', 'padre' => null],
        'estadisticas' => ['etiqueta' => 'Estadísticas', 'clave' => 'modulo_estadisticas_habilitado', 'padre' => null],
        'reparaciones' => ['etiqueta' => 'Reparaciones', 'clave' => 'modulo_reparaciones_habilitado', 'padre' => null],
        'usuarios' => ['etiqueta' => 'Usuarios', 'clave' => 'modulo_usuarios_habilitado', 'padre' => null],
        'configuracion' => ['etiqueta' => 'Configuración', 'clave' => 'modulo_configuracion_habilitado', 'padre' => null],
        'backups' => ['etiqueta' => 'Backups', 'clave' => 'modulo_backups_habilitado', 'padre' => 'configuracion'],
    ];

    public function __construct(private readonly ConfiguracionRepository $configuracionRepository)
    {
    }

    /** @return array<string, array{etiqueta: string, clave: string, padre: string|null, habilitada: bool}> */
    public function catalogo(): array
    {
        $catalogo = [];

        foreach (self::FUNCIONALIDADES as $codigo => $datos) {
            $catalogo[$codigo] = array_merge($datos, ['habilitada' => $this->habilitada($codigo)]);
        }

        return $catalogo;
    }

    public function habilitada(string $codigo): bool
    {
        $datos = self::FUNCIONALIDADES[$codigo] ?? null;
        $habilitada = $datos === null;

        if (is_array($datos)) {
            $configuracion = $this->configuracionRepository->obtenerGeneral();
            $habilitada = (string) ($configuracion[$datos['clave']] ?? '1') === '1';
            $padre = $datos['padre'];

            if ($padre !== null) {
                $habilitada = $habilitada && $this->habilitada($padre);
            }
        }

        return $habilitada;
    }

    public function moduloDePermiso(string $permiso): ?string
    {
        $prefijo = explode('.', $permiso)[0] ?? '';
        $mapa = [
            'cuentascorrientes' => 'cuentascorrientes',
            'configuracion' => 'configuracion',
            'listasprecios' => 'listasprecios',
        ];
        $modulo = array_key_exists($prefijo, self::FUNCIONALIDADES)
            ? $prefijo
            : ($mapa[$prefijo] ?? null);

        return $modulo;
    }

    public function moduloDeRuta(string $ruta): ?string
    {
        $prefijo = explode('.', $ruta)[0] ?? '';
        $modulo = array_key_exists($prefijo, self::FUNCIONALIDADES) ? $prefijo : null;

        if ($prefijo === 'cuentas-corrientes') {
            $modulo = str_contains($ruta, 'recibos') ? 'recibos' : 'cuentascorrientes';
        } elseif ($prefijo === 'contactos' || $prefijo === 'equipos') {
            $modulo = 'reparaciones';
        } elseif ($prefijo === 'configuracion') {
            $modulo = 'configuracion';
        } elseif ($prefijo === 'jobs') {
            $modulo = 'backups';
        }

        return $modulo;
    }

    /** @param array<int, string> $permisos @return array<int, string> */
    public function filtrarPermisos(array $permisos): array
    {
        $filtrados = array_values(array_filter($permisos, function (string $permiso): bool {
            $modulo = $this->moduloDePermiso($permiso);

            return $modulo === null || $this->habilitada($modulo);
        }));

        return $filtrados;
    }

    /** @return array<string, string> */
    public function datosPersistibles(array $entrada): array
    {
        $datos = [];

        foreach (self::FUNCIONALIDADES as $codigo => $definicion) {
            $padreHabilitado = $definicion['padre'] === null || ! empty($entrada[$definicion['padre']]);
            $datos[$definicion['clave']] = ! empty($entrada[$codigo]) && $padreHabilitado ? '1' : '0';
        }

        return $datos;
    }
}
