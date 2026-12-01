<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Ventas\Core\Domain\Valores\SistemasInstalados;

/** ARQ-010: Ventas y Reparaciones se instalan por separado. */
final class SistemasInstaladosTest extends TestCase
{
    public function test_los_dos_instalados_abre_ventas(): void
    {
        $sistemas = new SistemasInstalados(['ventas', 'reparaciones']);

        self::assertTrue($sistemas->ambos());
        self::assertSame('ventas', $sistemas->principal());
        self::assertSame('/inicio', $sistemas->rutaInicio());
    }

    public function test_solo_reparaciones_abre_su_propio_inicio(): void
    {
        $sistemas = new SistemasInstalados(['reparaciones']);

        self::assertFalse($sistemas->ambos());
        self::assertFalse($sistemas->instalado('ventas'));
        self::assertSame('reparaciones', $sistemas->principal());
        self::assertSame('/reparaciones/inicio', $sistemas->rutaInicio());
    }

    public function test_solo_ventas_no_incluye_reparaciones(): void
    {
        $sistemas = new SistemasInstalados(['ventas', 'otro', 'ventas']);

        self::assertSame(['ventas'], $sistemas->lista());
        self::assertFalse($sistemas->instalado('reparaciones'));
    }

    public function test_sin_ningun_sistema_valido_es_un_error(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new SistemasInstalados(['otro']);
    }
}
