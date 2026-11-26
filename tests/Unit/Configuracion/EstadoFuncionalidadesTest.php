<?php

declare(strict_types=1);

namespace Tests\Unit\Configuracion;

use PHPUnit\Framework\TestCase;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;

final class EstadoFuncionalidadesTest extends TestCase
{
    public function test_modulos_sin_configuracion_permanecen_habilitados(): void
    {
        $estado = new EstadoFuncionalidades($this->repositorio([]));

        self::assertTrue($estado->habilitada('productos'));
        self::assertTrue($estado->habilitada('ventas'));
        self::assertTrue($estado->habilitada('estadisticas'));
    }

    public function test_funcionalidad_hija_respeta_el_estado_del_modulo_padre(): void
    {
        $estado = new EstadoFuncionalidades($this->repositorio([
            'modulo_stock_habilitado' => '0',
            'stock_general_habilitado' => '1',
            'modulo_cuentascorrientes_habilitado' => '0',
            'funcionalidad_recibos_habilitada' => '1',
        ]));

        self::assertFalse($estado->habilitada('stock_general'));
        self::assertFalse($estado->habilitada('recibos'));
    }

    public function test_filtra_permisos_de_modulos_deshabilitados(): void
    {
        $estado = new EstadoFuncionalidades($this->repositorio([
            'modulo_productos_habilitado' => '0',
            'modulo_ventas_habilitado' => '1',
        ]));

        self::assertSame(['ventas.ver'], $estado->filtrarPermisos(['productos.ver', 'ventas.ver']));
    }

    /** @param array<string, mixed> $general */
    private function repositorio(array $general): ConfiguracionRepository
    {
        $repositorio = $this->createMock(ConfiguracionRepository::class);
        $repositorio->method('obtenerGeneral')->willReturn($general);

        return $repositorio;
    }
}
