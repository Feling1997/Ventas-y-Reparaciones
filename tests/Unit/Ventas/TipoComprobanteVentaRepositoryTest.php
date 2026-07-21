<?php

declare(strict_types=1);

namespace Tests\Unit\Ventas;

use PHPUnit\Framework\TestCase;
use Ventas\Ventas\Infrastructure\MemoriaTipoComprobanteVentaRepository;

final class TipoComprobanteVentaRepositoryTest extends TestCase
{
    public function test_solo_expone_ticket_y_presupuesto(): void
    {
        $tipos = (new MemoriaTipoComprobanteVentaRepository)->listar();

        self::assertSame([97, 99], array_keys($tipos));
        self::assertFalse($tipos[97]['fiscal']);
        self::assertSame('presupuesto', $tipos[99]['operacion']);
    }
}
