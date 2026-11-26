<?php

declare(strict_types=1);

namespace Tests\Unit\Exportaciones;

use PHPUnit\Framework\TestCase;
use Ventas\Exportaciones\Application\GenerarCsvBalanzaSystel;
use Ventas\Exportaciones\Application\PrepararPresentacionMonetariaReporte;
use Ventas\Exportaciones\Domain\Repositorios\ReporteExportacionRepository;
use Ventas\Exportaciones\Infrastructure\OoxmlGeneradorArchivoExcel;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use ZipArchive;

final class IntegracionMonetariaExportacionesTest extends TestCase
{
    public function test_reporte_operativo_usa_la_moneda_principal_actual(): void
    {
        $servicio = $this->servicioPresentacion($this->monedaArs());
        $resultado = $servicio->ejecutar(
            'catalogo-comercial',
            [['precio' => '1234.567']],
            [['clave' => 'precio', 'tipo' => 'moneda']]
        );

        self::assertSame('ARS', $resultado['filas'][0]['moneda']);
        self::assertSame('$ 1.234,57', $resultado['filas'][0]['precio_formateado']);
    }

    public function test_reporte_historico_usa_el_snapshot_usd(): void
    {
        $servicio = $this->servicioPresentacion($this->monedaArs());
        $resultado = $servicio->ejecutar(
            'ventas-periodo',
            [array_merge(['total' => '10.5'], $this->contextoUsd())],
            [['clave' => 'total', 'tipo' => 'moneda', 'total' => true]]
        );

        self::assertSame('USD', $resultado['filas'][0]['moneda']);
        self::assertSame('US$ 10.50', $resultado['filas'][0]['total_formateado']);
    }

    public function test_totales_historicos_no_mezclan_ars_y_usd(): void
    {
        $servicio = $this->servicioPresentacion($this->monedaArs());
        $filas = [
            array_merge(['total' => '100000'], $this->contextoArs()),
            array_merge(['total' => '100'], $this->contextoUsd()),
        ];
        $resultado = $servicio->ejecutar(
            'ventas-periodo',
            $filas,
            [['clave' => 'total', 'tipo' => 'moneda', 'total' => true]]
        );

        self::assertCount(2, $resultado['totales_monetarios']);
        self::assertSame('ARS', $resultado['totales_monetarios'][0]['codigo']);
        self::assertSame('$ 100.000,00', $resultado['totales_monetarios'][0]['valores_formateados']['total']);
        self::assertSame('USD', $resultado['totales_monetarios'][1]['codigo']);
        self::assertSame('US$ 100.00', $resultado['totales_monetarios'][1]['valores_formateados']['total']);
        self::assertArrayNotHasKey('total', $resultado['totales']);
    }

    public function test_excel_multimoneda_no_contiene_formato_fijo_ars(): void
    {
        $reporte = [
            'id' => 'ventas-periodo',
            'titulo' => 'Ventas por período',
            'columnas' => [
                ['clave' => 'total', 'etiqueta' => 'Total', 'tipo' => 'moneda'],
                ['clave' => 'moneda', 'etiqueta' => 'Moneda', 'tipo' => 'texto'],
            ],
            'filas' => [
                ['total_formateado' => '$ 100,00', 'moneda' => 'ARS'],
                ['total_formateado' => 'US$ 10.00', 'moneda' => 'USD'],
            ],
            'totales' => [],
            'totales_monetarios' => [
                ['codigo' => 'ARS', 'valores_formateados' => ['total' => '$ 100,00']],
                ['codigo' => 'USD', 'valores_formateados' => ['total' => 'US$ 10.00']],
            ],
            'filtros' => [],
            'nota' => '',
        ];
        $archivo = (new OoxmlGeneradorArchivoExcel)->generar($reporte, []);
        $ruta = tempnam(sys_get_temp_dir(), 'excel_b37_');
        file_put_contents($ruta, $archivo['contenido']);
        $zip = new ZipArchive;
        $zip->open($ruta);
        $hoja = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $estilos = (string) $zip->getFromName('xl/styles.xml');
        $zip->close();
        unlink($ruta);

        self::assertStringContainsString('$ 100,00', $hoja);
        self::assertStringContainsString('US$ 10.00', $hoja);
        self::assertStringContainsString('Total ARS', $hoja);
        self::assertStringContainsString('Total USD', $hoja);
        self::assertStringNotContainsString('[$$-es-AR]', $estilos);
    }

    public function test_csv_systel_conserva_precio_numerico_sin_simbolo(): void
    {
        $repository = $this->createMock(ReporteExportacionRepository::class);
        $repository->method('productosBalanza')->willReturn([[
            'categoria' => '',
            'codigo' => '123',
            'producto' => 'Harina',
            'precio' => '1234.567',
            'activo' => 1,
            'unidad' => 'kg',
        ]]);
        $resultado = (new GenerarCsvBalanzaSystel($repository))->ejecutar();
        $contenido = mb_convert_encoding($resultado['contenido'], 'UTF-8', 'Windows-1252');

        self::assertStringContainsString(';1234.57;1234.57;', $contenido);
        self::assertStringNotContainsString('$', $contenido);
        self::assertSame(1, $resultado['exportados']);
    }

    private function servicioPresentacion(Moneda $principal): PrepararPresentacionMonetariaReporte
    {
        $repository = $this->createMock(MonedaRepository::class);
        $repository->expects(self::once())->method('obtenerPrincipal')->willReturn($principal);
        $servicio = new PrepararPresentacionMonetariaReporte(
            new ObtenerContextoMonedaPrincipal($repository),
            new FormateadorMoneda($repository)
        );

        return $servicio;
    }

    private function monedaArs(): Moneda
    {
        $moneda = new Moneda(1, 'Peso argentino', 'ARS', '$', 2, ',', '.', 'antes', '1', true, true);

        return $moneda;
    }

    /** @return array<string, int|string> */
    private function contextoArs(): array
    {
        $contexto = [
            'moneda_id' => 1,
            'moneda_codigo' => 'ARS',
            'moneda_nombre' => 'Peso argentino',
            'moneda_simbolo' => '$',
            'moneda_decimales' => 2,
            'moneda_separador_decimal' => ',',
            'moneda_separador_miles' => '.',
            'moneda_posicion_simbolo' => 'antes',
        ];

        return $contexto;
    }

    /** @return array<string, int|string> */
    private function contextoUsd(): array
    {
        $contexto = [
            'moneda_id' => 2,
            'moneda_codigo' => 'USD',
            'moneda_nombre' => 'Dólar estadounidense',
            'moneda_simbolo' => 'US$',
            'moneda_decimales' => 2,
            'moneda_separador_decimal' => '.',
            'moneda_separador_miles' => ',',
            'moneda_posicion_simbolo' => 'antes',
        ];

        return $contexto;
    }
}
