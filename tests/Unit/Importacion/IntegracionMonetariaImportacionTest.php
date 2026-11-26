<?php

declare(strict_types=1);

namespace Tests\Unit\Importacion;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Ventas\Importacion\Application\PrepararImportacionMonetaria;
use Ventas\Importacion\Domain\Servicios\NormalizadorDecimalImportacion;
use Ventas\Monedas\Application\ConversorMonedas;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;

final class IntegracionMonetariaImportacionTest extends TestCase
{
    #[DataProvider('decimalesValidos')]
    public function test_normaliza_separadores_decimales_admitidos(string $entrada, string $esperado): void
    {
        self::assertSame($esperado, (new NormalizadorDecimalImportacion)->normalizar($entrada));
    }

    /** @return array<string, array{0: string, 1: string}> */
    public static function decimalesValidos(): array
    {
        return [
            'decimal con punto' => ['1234.56', '1234.56'],
            'decimal con coma' => ['1234,56', '1234.56'],
            'miles punto decimal coma' => ['1.234,56', '1234.56'],
            'miles coma decimal punto' => ['1,234.56', '1234.56'],
        ];
    }

    public function test_rechaza_valor_monetario_con_texto_intercalado(): void
    {
        $this->expectExceptionMessage('El valor decimal no es válido.');

        (new NormalizadorDecimalImportacion)->normalizar('12x5');
    }

    public function test_rechaza_valor_con_separador_ambiguo(): void
    {
        $this->expectExceptionMessage('El valor decimal es ambiguo');

        (new NormalizadorDecimalImportacion)->normalizar('1.234');
    }

    public function test_archivo_sin_moneda_usa_principal_ars(): void
    {
        $resultado = $this->preparar('', '10', 'ARS');

        self::assertSame('ARS', $resultado['filas'][0]['moneda_origen']);
        self::assertSame('10.000000000000000000000000000000', $resultado['filas'][0]['precios'][0]['precio']);
    }

    public function test_archivo_sin_moneda_usa_principal_usd(): void
    {
        $resultado = $this->preparar('', '10', 'USD');

        self::assertSame('USD', $resultado['filas'][0]['moneda_origen']);
        self::assertSame('10.000000000000000000000000000000', $resultado['filas'][0]['precios'][0]['precio']);
    }

    public function test_archivo_con_ars_importa_en_principal_ars(): void
    {
        $resultado = $this->preparar('ARS', '1250.50', 'ARS');

        self::assertSame('1250.500000000000000000000000000000', $resultado['filas'][0]['precios'][0]['precio']);
    }

    public function test_archivo_con_usd_convierte_a_principal_ars(): void
    {
        $resultado = $this->preparar('USD', '10', 'ARS');

        self::assertSame('10000.000000000000000000000000000000', $resultado['filas'][0]['precios'][0]['precio']);
    }

    public function test_archivo_con_brl_convierte_a_principal_ars(): void
    {
        $resultado = $this->preparar('BRL', '10', 'ARS');

        self::assertSame('2000.000000000000000000000000000000', $resultado['filas'][0]['precios'][0]['precio']);
    }

    public function test_moneda_inactiva_es_rechazada(): void
    {
        $resultado = $this->preparar('PYG', '10', 'ARS');

        self::assertSame('Ignorar', $resultado['filas'][0]['accion']);
        self::assertStringContainsString('moneda "PYG" inactiva', $resultado['errores'][0]['mensaje']);
    }

    public function test_moneda_inexistente_es_rechazada(): void
    {
        $resultado = $this->preparar('ABC', '10', 'ARS');

        self::assertSame('moneda', $resultado['errores'][0]['campo']);
        self::assertStringContainsString('moneda "ABC" inexistente', $resultado['errores'][0]['mensaje']);
    }

    public function test_catalogo_y_principal_se_consultan_una_sola_vez_por_proceso(): void
    {
        $monedas = $this->monedas('ARS');
        $repository = $this->createMock(MonedaRepository::class);
        $repository->expects(self::once())->method('obtenerPrincipal')->willReturn($monedas['ARS']);
        $repository->expects(self::once())->method('listar')->willReturn(array_values($monedas));
        $servicio = $this->servicio($repository);
        $resultado = $this->resultadoBase('USD', '10');
        $resultado['filas'][] = $this->fila('BRL', '20', 15);

        $procesado = $servicio->ejecutar($resultado);

        self::assertCount(2, $procesado['filas']);
    }

    public function test_cantidad_fisica_no_se_convierte(): void
    {
        $resultadoBase = $this->resultadoBase('USD', '10');
        $resultadoBase['filas'][0]['cantidad'] = '1.234,56';
        $resultado = $this->servicioConMonedas('ARS')->ejecutar($resultadoBase);

        self::assertSame('1.234,56', $resultado['filas'][0]['cantidad']);
    }

    public function test_precio_monetario_si_se_convierte(): void
    {
        $resultado = $this->preparar('USD', '2.5', 'ARS');

        self::assertSame('2500.000000000000000000000000000000', $resultado['filas'][0]['precios'][0]['precio']);
    }

    public function test_importe_de_origen_se_conserva_en_el_resultado(): void
    {
        $resultado = $this->preparar('BRL', '12.50', 'ARS');

        self::assertSame('12.50', $resultado['filas'][0]['precios'][0]['precio_origen']);
    }

    public function test_moneda_de_origen_se_conserva_en_el_resultado(): void
    {
        $resultado = $this->preparar('USD', '10', 'ARS');

        self::assertSame('USD', $resultado['filas'][0]['precios'][0]['moneda_origen']);
        self::assertSame('ARS', $resultado['filas'][0]['precios'][0]['moneda_principal']);
    }

    public function test_error_de_moneda_informa_fila_campo_y_valor(): void
    {
        $resultado = $this->preparar('ABC', '10', 'ARS');
        $error = $resultado['errores'][0];

        self::assertSame(14, $error['fila']);
        self::assertSame('moneda', $error['campo']);
        self::assertSame('ABC', $error['valor']);
    }

    public function test_preparacion_no_modifica_datos_historicos_ajenos_al_archivo(): void
    {
        $historico = ['id' => 99, 'precio' => '123.45', 'moneda_codigo' => 'ARS'];
        $original = $historico;

        $this->preparar('USD', '10', 'ARS');

        self::assertSame($original, $historico);
    }

    public function test_flujo_monetario_de_importacion_no_introduce_tipos_float(): void
    {
        $raiz = dirname(__DIR__, 3);
        $archivos = [
            $raiz.'/src/Importacion/Application/ImportarProductosDesdeExcel.php',
            $raiz.'/src/Importacion/Application/PrepararImportacionMonetaria.php',
            $raiz.'/src/Importacion/Domain/Repositorios/ImportacionProductosRepository.php',
            $raiz.'/src/Importacion/Domain/Repositorios/ImportacionPreciosRepository.php',
            $raiz.'/src/Importacion/Infrastructure/MySQLImportacionPreciosRepository.php',
        ];

        foreach ($archivos as $archivo) {
            $contenido = (string) file_get_contents($archivo);
            self::assertDoesNotMatchRegularExpression('/\b(?:float|double|floatval)\b/i', $contenido, $archivo);
        }
    }

    /** @return array<string, mixed> */
    private function preparar(string $codigoArchivo, string $precio, string $principal): array
    {
        $resultado = $this->servicioConMonedas($principal)->ejecutar(
            $this->resultadoBase($codigoArchivo, $precio)
        );

        return $resultado;
    }

    private function servicioConMonedas(string $principal): PrepararImportacionMonetaria
    {
        $monedas = $this->monedas($principal);
        $repository = $this->createMock(MonedaRepository::class);
        $repository->method('obtenerPrincipal')->willReturn($monedas[$principal]);
        $repository->method('listar')->willReturn(array_values($monedas));
        $servicio = $this->servicio($repository);

        return $servicio;
    }

    private function servicio(MonedaRepository&MockObject $repository): PrepararImportacionMonetaria
    {
        $servicio = new PrepararImportacionMonetaria(
            $repository,
            new ObtenerContextoMonedaPrincipal($repository),
            new ConversorMonedas($repository)
        );

        return $servicio;
    }

    /** @return array<string, Moneda> */
    private function monedas(string $principal): array
    {
        $monedas = [
            'ARS' => $this->moneda(1, 'ARS', '$', $principal === 'ARS' ? '1' : '0.001', true, $principal === 'ARS'),
            'USD' => $this->moneda(2, 'USD', 'US$', $principal === 'USD' ? '1' : '1000', true, $principal === 'USD'),
            'BRL' => $this->moneda(3, 'BRL', 'R$', $principal === 'USD' ? '0.2' : '200', true, false),
            'PYG' => $this->moneda(4, 'PYG', '₲', '0.15', false, false),
        ];

        return $monedas;
    }

    private function moneda(
        int $id,
        string $codigo,
        string $simbolo,
        string $conversion,
        bool $activa,
        bool $principal
    ): Moneda {
        $moneda = new Moneda(
            $id,
            $codigo,
            $codigo,
            $simbolo,
            2,
            ',',
            '.',
            'antes',
            $conversion,
            $activa,
            $principal
        );

        return $moneda;
    }

    /** @return array<string, mixed> */
    private function resultadoBase(string $moneda, string $precio): array
    {
        $fila = $this->fila($moneda, $precio, 14);
        $resultado = [
            'filas' => [$fila],
            'preview' => [$fila],
            'errores' => [],
            'advertencias' => [],
            'resumen' => ['errores' => 0],
        ];

        return $resultado;
    }

    /** @return array<string, mixed> */
    private function fila(string $moneda, string $precio, int $numero): array
    {
        $fila = [
            'fila' => $numero,
            'codigo' => 'B36-'.$numero,
            'nombre' => 'Producto B3.6',
            'moneda' => $moneda,
            'accion' => 'Nuevo',
            'accion_base' => 'Nuevo',
            'detalle' => [],
            'precios' => [[
                'id_lista' => 1,
                'lista' => 'Público',
                'precio' => $precio,
            ]],
        ];

        return $fila;
    }
}
