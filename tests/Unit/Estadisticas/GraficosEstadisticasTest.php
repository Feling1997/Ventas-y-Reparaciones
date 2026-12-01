<?php

declare(strict_types=1);

namespace Tests\Unit\Estadisticas;

use PHPUnit\Framework\TestCase;
use Ventas\Estadisticas\UI\GraficosEstadisticas;

/**
 * UI-020: geometría de los gráficos de Estadísticas (SVG y Tailwind, sin JavaScript).
 */
final class GraficosEstadisticasTest extends TestCase
{
    public function test_evolucion_suma_ventas_por_etiqueta_y_separa_facturacion_por_moneda(): void
    {
        $evolucion = (new GraficosEstadisticas())->evolucion([
            ['etiqueta' => '01/11', 'moneda_codigo' => 'ARS', 'ventas' => 3, 'altura_facturacion' => 60, 'facturacion_formateada' => '$ 10'],
            ['etiqueta' => '02/11', 'moneda_codigo' => 'ARS', 'ventas' => 5, 'altura_facturacion' => 100, 'facturacion_formateada' => '$ 20'],
            ['etiqueta' => '02/11', 'moneda_codigo' => 'USD', 'ventas' => 1, 'altura_facturacion' => 100, 'facturacion_formateada' => 'US$ 2'],
        ]);

        self::assertSame(['01/11', '02/11'], $evolucion['etiquetas']);
        self::assertSame([3, 6], $evolucion['ventas']);
        self::assertSame(10, $evolucion['maximo']);
        self::assertSame(['ARS', 'USD'], array_keys($evolucion['monedas']));
        self::assertCount(2, $evolucion['puntos']);
        self::assertStringStartsWith('M', $evolucion['area']);
        self::assertSame([0, 5, 10], array_column($evolucion['guias'], 'valor'));
    }

    public function test_dona_reparte_la_circunferencia_en_orden(): void
    {
        $dona = (new GraficosEstadisticas())->dona([
            ['etiqueta' => 'Efectivo', 'porcentaje' => 60.0, 'detalle' => ''],
            ['etiqueta' => 'Tarjeta', 'porcentaje' => 40.0, 'detalle' => ''],
        ]);

        self::assertSame('60 40', $dona[0]['guion']);
        self::assertSame(25.0, (float) $dona[0]['desfase']);
        self::assertSame(-35.0, (float) $dona[1]['desfase']);
        self::assertNotSame($dona[0]['color'], $dona[1]['color']);
    }

    public function test_semana_y_horas_completan_los_huecos_con_cero(): void
    {
        $graficos = new GraficosEstadisticas();
        $semana = $graficos->semana([['etiqueta' => 'Martes', 'ventas' => 4], ['etiqueta' => 'Domingo', 'ventas' => 2]]);
        $horas = $graficos->horas([['hora' => 10, 'ventas' => 3]]);

        self::assertSame(['Lun', 'Mar', 'Mié', 'Jue', 'Vie', 'Sáb', 'Dom'], array_column($semana, 'etiqueta'));
        self::assertSame([0, 100, 0, 0, 0, 0, 50], array_column($semana, 'porcentaje'));
        self::assertCount(24, $horas);
        self::assertSame(3, $horas[10]['ventas']);
        self::assertSame(0, $horas[11]['ventas']);
    }

    public function test_proporciones_y_tendencia(): void
    {
        $graficos = new GraficosEstadisticas();

        self::assertSame([100, 50, 0], $graficos->proporciones([10, 5, 0]));
        self::assertSame('', $graficos->tendencia([4]));
        self::assertSame('0,2 50,28 100,15', $graficos->tendencia([4, 0, 2]));
    }

    public function test_actividad_suaviza_dos_series_y_ubica_las_etiquetas_de_la_dona(): void
    {
        $graficos = new GraficosEstadisticas();
        $actividad = $graficos->actividad([
            ['etiqueta' => 'Lun', 'actual' => 3, 'anterior' => 1],
            ['etiqueta' => 'Mar', 'actual' => 7, 'anterior' => 2],
            ['etiqueta' => 'Mié', 'actual' => 2, 'anterior' => 4],
        ]);
        $etiquetas = $graficos->etiquetasDona($graficos->dona([
            ['etiqueta' => 'Efectivo', 'porcentaje' => 65.0, 'detalle' => ''],
            ['etiqueta' => 'Tarjeta', 'porcentaje' => 35.0, 'detalle' => ''],
        ]));

        self::assertStringStartsWith('M0,126 C', $actividad['actual']['curva']);
        self::assertStringEndsWith(' Z', $actividad['anterior']['area']);
        self::assertSame([10, 8, 5, 3, 0], array_column($actividad['guias'], 'valor'));
        self::assertSame(7, $actividad['puntos'][1]['actual']);
        self::assertSame('izquierda', $etiquetas[0]['alineacion']);
        self::assertSame('derecha', $etiquetas[1]['alineacion']);
        self::assertSame(['maximo' => 50, 'marcas' => [0, 25, 50]], $graficos->ejeBarras([30, 11, 4]));
    }
}
