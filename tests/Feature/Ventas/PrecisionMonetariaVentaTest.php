<?php

declare(strict_types=1);

namespace Tests\Feature\Ventas;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PrecisionMonetariaVentaTest extends TestCase
{
    public function test_columnas_monetarias_del_flujo_de_venta_tienen_precision_segura(): void
    {
        $columnas = [
            'ventas' => ['total'],
            'detalle_venta' => ['precio_unit', 'costo_unit', 'subtotal'],
            'ventas_pagos' => ['importe', 'saldo_anterior', 'saldo_nuevo'],
            'cuentas_corrientes' => ['importe_financiado', 'importe_interes', 'saldo_inicial', 'total', 'saldo'],
            'cuentas_corrientes_cuotas' => ['monto', 'saldo_pendiente'],
            'cuentas_corrientes_historial' => ['importe', 'saldo_anterior', 'saldo_nuevo'],
        ];

        foreach ($columnas as $tabla => $campos) {
            $tipos = DB::table('information_schema.columns')
                ->selectRaw('COLUMN_NAME AS nombre_columna, COLUMN_TYPE AS tipo_columna')
                ->whereRaw('table_schema = DATABASE()')
                ->where('table_name', $tabla)
                ->whereIn('column_name', $campos)
                ->pluck('tipo_columna', 'nombre_columna');

            foreach ($campos as $campo) {
                self::assertSame('decimal(65,30)', strtolower((string) ($tipos[$campo] ?? '')), $tabla.'.'.$campo);
            }
        }
    }

    public function test_venta_historica_conserva_importe_y_snapshot_despues_de_ampliar_precision(): void
    {
        $venta = DB::table('ventas')->where('id', 48)->firstOrFail();

        self::assertSame(0, bccomp('2000', (string) $venta->total, 30));
        self::assertSame('ARS', (string) $venta->moneda_codigo);
        self::assertSame('$', (string) $venta->moneda_simbolo);
        self::assertSame(2, (int) $venta->moneda_decimales);
    }

    public function test_no_duplica_contexto_en_detalles_cuotas_ni_pagos(): void
    {
        $tablas = ['detalle_venta', 'ventas_pagos', 'cuentas_corrientes_cuotas'];

        foreach ($tablas as $tabla) {
            $existe = DB::table('information_schema.columns')
                ->whereRaw('table_schema = DATABASE()')
                ->where('table_name', $tabla)
                ->where('column_name', 'moneda_codigo')
                ->exists();

            self::assertFalse($existe, $tabla);
        }
    }
}
