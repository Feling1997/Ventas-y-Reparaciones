<?php

declare(strict_types=1);

namespace Ventas\Inicio\Application;

use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Core\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;

final class AutorizarInicio
{
    public const ACCESOS = [
        'ventas.nueva' => ['Nueva venta', 'bi-cart-plus', 'ventas', 'ventas.crear'],
        'productos.index' => ['Productos', 'bi-box-seam', 'productos', 'productos.ver'],
        'clientes.index' => ['Clientes', 'bi-people', 'clientes', 'clientes.ver'],
        'stock.index' => ['Stock', 'bi-boxes', 'stock', 'stock.ver'],
        'presupuestos.index' => ['Presupuestos', 'bi-file-earmark-text', 'presupuestos', 'presupuestos.ver'],
        'cuentas-corrientes.index' => ['Cuentas corrientes', 'bi-wallet2', 'cuentascorrientes', 'cuentascorrientes.ver'],
    ];

    public function __construct(private readonly EstadoFuncionalidades $funcionalidades,
        private readonly PermisoRepository $permisos, private readonly VerificarUsuarioSistema $sistema)
    {
    }

    public function ejecutar(int $usuarioId): array
    {
        $esSistema = $usuarioId > 0 && $this->sistema->ejecutar($usuarioId);
        $modulos = [];
        $autorizaciones = [];
        $comprobaciones = array_merge(array_values(self::ACCESOS), [
            ['', '', 'ventas', 'ventas.ver'], ['', '', 'estadisticas', 'estadisticas.ver'],
        ]);
        foreach ($comprobaciones as [, , $modulo, $permiso]) {
            $modulos[$modulo] ??= $this->funcionalidades->habilitada($modulo);
            $autorizaciones[$permiso] ??= $usuarioId > 0 && $modulos[$modulo]
                && ($esSistema || $this->permisos->usuarioTienePermiso($usuarioId, $permiso));
        }

        return $autorizaciones;
    }
}
