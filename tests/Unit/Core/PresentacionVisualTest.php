<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use PHPUnit\Framework\TestCase;
use Ventas\Core\Domain\Servicios\PresentacionVisual;

final class PresentacionVisualTest extends TestCase
{
    public function test_limita_decimales_visuales_sin_completar_ceros(): void
    {
        self::assertSame('1287,5', PresentacionVisual::decimal('1287.500000000000000000000000000000'));
        self::assertSame('1000', PresentacionVisual::decimal('1000.000000000000000000000000000000'));
        self::assertSame('45,5', PresentacionVisual::decimal('45.500000000000000000000000000000'));
        self::assertSame('12,125', PresentacionVisual::decimal('12.125000000000000000000000000000'));
        self::assertSame('10,123', PresentacionVisual::decimal('10.123456789'));
    }

    public function test_entrega_decimales_compatibles_con_inputs_numericos(): void
    {
        self::assertSame('1287.5', PresentacionVisual::decimalEntrada('1287.500000000000000000000000000000'));
        self::assertSame('12.125', PresentacionVisual::decimalEntrada('12.125900000000000000000000000000'));
    }

    public function test_normaliza_identificadores_y_unidades_solo_para_presentacion(): void
    {
        $unidadPersistida = 'kg';

        self::assertSame('Nº 35', PresentacionVisual::identificador(35));
        self::assertSame('Kg', PresentacionVisual::unidad($unidadPersistida));
        self::assertSame('kg', $unidadPersistida);
        self::assertSame('Unidad', PresentacionVisual::unidad('unidad'));
        self::assertSame('U', PresentacionVisual::unidad('u'));
    }

    public function test_identifica_documento_sin_alterar_numero_ni_ceros_iniciales(): void
    {
        $documentoPersistido = '00123456';

        self::assertSame('DNI: 00123456', PresentacionVisual::documento('dni', $documentoPersistido));
        self::assertSame('', PresentacionVisual::documento('DNI', ''));
        self::assertSame('DOCUMENTO: 00123456', PresentacionVisual::documento('', $documentoPersistido));
        self::assertSame('00123456', $documentoPersistido);
    }

    public function test_normaliza_referencias_comerciales_sin_modificar_el_texto_origen(): void
    {
        $textoPersistido = 'Pago aplicado a Venta #35';

        self::assertSame('Pago aplicado a Venta Nº 35', PresentacionVisual::referenciasComerciales($textoPersistido));
        self::assertSame('Pago aplicado a Venta #35', $textoPersistido);
    }
}
