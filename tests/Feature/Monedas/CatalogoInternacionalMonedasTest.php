<?php

declare(strict_types=1);

namespace Tests\Feature\Monedas;

use App\Models\Moneda as ModeloMoneda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Infrastructure\CatalogoMonedasIcuRepository;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;

final class CatalogoInternacionalMonedasTest extends TestCase
{
    use DatabaseTransactions;

    public function test_incluye_catalogo_internacional_sin_consultas_externas(): void
    {
        $catalogo = new CatalogoMonedasIcuRepository;
        $paises = $catalogo->paises();
        $monedas = $catalogo->monedas();

        self::assertCount(249, $paises);
        self::assertCount(282, $monedas);
        $this->assertPais($paises, 'AR', 'ARS', '$', 2);
        $this->assertPais($paises, 'BR', 'BRL', 'R$', 2);
        $this->assertPais($paises, 'PY', 'PYG', '₲', 0);
        $this->assertPais($paises, 'US', 'USD', 'US$', 2);
    }

    public function test_catalogo_permite_encontrar_por_nombre_codigo_y_simbolo(): void
    {
        $monedas = (new CatalogoMonedasIcuRepository)->monedas();

        self::assertContains('USD', $this->buscarCodigos($monedas, 'dol'));
        self::assertContains('EUR', $this->buscarCodigos($monedas, 'eu'));
        self::assertContains('BRL', $this->buscarCodigos($monedas, 'rea'));
        self::assertContains('PYG', $this->buscarCodigos($monedas, '₲'));
    }

    public function test_formateador_respeta_decimales_separadores_y_posicion_del_simbolo(): void
    {
        $principal = ModeloMoneda::query()->where('es_base', true)->firstOrFail();
        $principal->update([
            'simbolo' => '$',
            'decimales' => 2,
            'separador_decimal' => ',',
            'separador_miles' => '.',
            'posicion_simbolo' => 'antes',
        ]);
        $formateador = new FormateadorMoneda(new EloquentMonedaRepository);

        self::assertSame('$ 1.234,50', $formateador->formatearPrincipal('1234.5'));
        self::assertSame('¥ 1.235', $formateador->formatear('1234.5', '¥', 0));
        self::assertSame('1.234,50 CHF', $formateador->formatear('1234.5', 'CHF', 2, ',', '.', 'despues'));
        self::assertSame('₿ 0,12345679', $formateador->formatear('0.123456789', '₿', 8));
    }

    /** @param array<int, array<string, int|string|null>> $paises */
    private function assertPais(
        array $paises,
        string $codigo,
        string $moneda,
        string $simbolo,
        int $decimales
    ): void {
        $pais = collect($paises)->firstWhere('codigo', $codigo);

        self::assertIsArray($pais);
        self::assertSame($moneda, $pais['moneda_codigo']);
        self::assertSame($simbolo, $pais['simbolo']);
        self::assertSame($decimales, $pais['decimales']);
    }

    /**
     * @param array<int, array<string, int|string>> $monedas
     * @return string[]
     */
    private function buscarCodigos(array $monedas, string $termino): array
    {
        $consulta = $this->normalizar($termino);
        $coincidencias = array_filter(
            $monedas,
            fn (array $moneda): bool => str_contains(
                $this->normalizar($moneda['nombre'].' '.$moneda['codigo'].' '.$moneda['simbolo']),
                $consulta
            )
        );
        $resultado = array_values(array_map(
            static fn (array $moneda): string => (string) $moneda['codigo'],
            $coincidencias
        ));

        return $resultado;
    }

    private function normalizar(string $texto): string
    {
        $transliterado = transliterator_transliterate('NFD; [:Nonspacing Mark:] Remove; NFC', $texto);
        $resultado = mb_strtolower(is_string($transliterado) ? $transliterado : $texto);

        return $resultado;
    }
}
