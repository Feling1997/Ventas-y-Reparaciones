<?php

declare(strict_types=1);

namespace Tests\Unit\Ventas;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Ventas\Ventas\Application\NuevaVenta\QuitarItemCarritoVenta;
use Ventas\Ventas\Infrastructure\NuevaVenta\SesionCarritoVentaRepository;

final class IdentidadCarritoVentaTest extends TestCase
{
    #[RunInSeparateProcess]
    public function test_detalles_repetidos_conservan_identidad_al_reindexar_y_actualizar(): void
    {
        session_save_path(dirname(__DIR__, 3).'/storage/framework/sessions');
        session_start(['use_cookies' => false, 'cache_limiter' => '']);
        $_SESSION['carrito'] = [
            ['id_producto' => 7, 'cantidad' => 1],
            ['id_producto' => 7, 'cantidad' => 4],
            ['id_producto' => 9, 'cantidad' => 2],
        ];

        try {
            $repositorio = new SesionCarritoVentaRepository();
            $original = $repositorio->obtener();
            self::assertCount(3, array_unique(array_column($original, 'clave_detalle')));
            self::assertSame($original, $repositorio->obtener());

            $restante = (new QuitarItemCarritoVenta($repositorio))->ejecutar(0, 0);
            self::assertSame($original[1]['clave_detalle'], $restante[0]['clave_detalle']);
            self::assertSame($original[2]['clave_detalle'], $restante[1]['clave_detalle']);
            $restante[0]['cantidad'] = 5;
            $repositorio->guardar($restante);
            self::assertSame($restante, $repositorio->obtener());
        } finally {
            $_SESSION = [];
            session_destroy();
        }
    }
}
