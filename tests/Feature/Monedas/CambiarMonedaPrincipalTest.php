<?php

declare(strict_types=1);

namespace Tests\Feature\Monedas;

use App\Models\Moneda as ModeloMoneda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Ventas\Monedas\Application\ActualizarMoneda;
use Ventas\Monedas\Application\CambiarMonedaPrincipal;
use Ventas\Monedas\Domain\Excepciones\MonedaBaseInmutable;
use Ventas\Monedas\Domain\Excepciones\MonedaNoEncontrada;
use Ventas\Monedas\Domain\Excepciones\MonedaPrincipalInactiva;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;

final class CambiarMonedaPrincipalTest extends TestCase
{
    use DatabaseTransactions;

    public function test_cambia_la_principal_y_recalcula_todas_las_cotizaciones(): void
    {
        $monedas = $this->prepararEscenario();
        $idsAnteriores = ModeloMoneda::query()->orderBy('id')->pluck('id')->all();
        $casoUso = new CambiarMonedaPrincipal(new EloquentMonedaRepository);
        $resultado = $casoUso->ejecutar(
            (int) $monedas['USD']->id,
            $this->datosPeticion($monedas['USD'], true)
        );
        $usd = $monedas['USD']->fresh();
        $ars = $monedas['ARS']->fresh();
        $brl = $monedas['BRL']->fresh();
        $pyg = $monedas['PYG']->fresh();
        $idsPosteriores = ModeloMoneda::query()->orderBy('id')->pluck('id')->all();

        self::assertSame(1, ModeloMoneda::query()->where('es_base', true)->count());
        self::assertTrue((bool) $usd?->es_base);
        self::assertTrue((bool) $usd?->activa);
        self::assertSame('1.000000000000000000000000000000', $usd?->valor_conversion);
        self::assertSame('0.001000000000000000000000000000', $ars?->valor_conversion);
        self::assertSame('0.200000000000000000000000000000', $brl?->valor_conversion);
        self::assertSame('0.000500000000000000000000000000', $pyg?->valor_conversion);
        self::assertSame($idsAnteriores, $idsPosteriores);
        self::assertSame((int) $usd?->id, $resultado[0]->id());
    }

    public function test_rechaza_una_moneda_inactiva_y_revierte_toda_la_operacion(): void
    {
        $monedas = $this->prepararEscenario();
        $monedas['USD']->forceFill(['activa' => false])->save();
        $estadoAnterior = $this->estadoPersistido();
        $casoUso = new CambiarMonedaPrincipal(new EloquentMonedaRepository);
        $excepcionCapturada = false;

        try {
            $casoUso->ejecutar(
                (int) $monedas['USD']->id,
                $this->datosPeticion($monedas['USD'], true)
            );
        } catch (MonedaPrincipalInactiva) {
            $excepcionCapturada = true;
        }

        self::assertTrue($excepcionCapturada);
        self::assertSame($estadoAnterior, $this->estadoPersistido());
    }

    public function test_rechaza_una_moneda_inexistente_sin_alterar_la_principal(): void
    {
        $this->prepararEscenario();
        $estadoAnterior = $this->estadoPersistido();
        $casoUso = new CambiarMonedaPrincipal(new EloquentMonedaRepository);
        $excepcionCapturada = false;

        try {
            $casoUso->ejecutar(999999999, [
                'nombre' => 'Inexistente',
                'codigo' => 'XXX',
                'simbolo' => 'X',
                'valor_conversion' => '1',
                'activa' => true,
                'es_base' => true,
            ]);
        } catch (MonedaNoEncontrada) {
            $excepcionCapturada = true;
        }

        self::assertTrue($excepcionCapturada);
        self::assertSame($estadoAnterior, $this->estadoPersistido());
    }

    public function test_no_permite_desactivar_ni_quitar_la_moneda_principal(): void
    {
        $monedas = $this->prepararEscenario();
        $casoUso = new ActualizarMoneda(new EloquentMonedaRepository);
        $excepcionCapturada = false;

        try {
            $casoUso->ejecutar(
                (int) $monedas['ARS']->id,
                $this->datosPeticion($monedas['ARS'], false)
            );
        } catch (MonedaBaseInmutable) {
            $excepcionCapturada = true;
        }

        $ars = $monedas['ARS']->fresh();
        self::assertTrue($excepcionCapturada);
        self::assertTrue((bool) $ars?->es_base);
        self::assertTrue((bool) $ars?->activa);
        self::assertSame('1.000000000000000000000000000000', $ars?->valor_conversion);
    }

    public function test_la_principal_aparece_primera_en_el_listado(): void
    {
        $monedas = $this->prepararEscenario();
        $casoUso = new CambiarMonedaPrincipal(new EloquentMonedaRepository);
        $resultado = $casoUso->ejecutar(
            (int) $monedas['BRL']->id,
            $this->datosPeticion($monedas['BRL'], true)
        );

        self::assertSame((int) $monedas['BRL']->id, $resultado[0]->id());
        self::assertTrue($resultado[0]->esBase());
        self::assertTrue($resultado[0]->activa());
        self::assertSame('1.000000000000000000000000000000', $resultado[0]->valorConversion());
    }

    /** @return array<string, ModeloMoneda> */
    private function prepararEscenario(): array
    {
        ModeloMoneda::query()->update(['es_base' => false]);
        $valores = [
            'ARS' => ['valor_conversion' => '1', 'activa' => true, 'es_base' => true],
            'USD' => ['valor_conversion' => '1000', 'activa' => true, 'es_base' => false],
            'BRL' => ['valor_conversion' => '200', 'activa' => true, 'es_base' => false],
            'PYG' => ['valor_conversion' => '0.5', 'activa' => true, 'es_base' => false],
        ];
        $resultado = [];

        foreach ($valores as $codigo => $datos) {
            $modelo = ModeloMoneda::query()->where('codigo', $codigo)->firstOrFail();
            $modelo->forceFill($datos)->save();
            $resultado[$codigo] = $modelo;
        }

        return $resultado;
    }

    /** @return array<string, bool|string> */
    private function datosPeticion(ModeloMoneda $moneda, bool $esBase): array
    {
        $resultado = [
            'nombre' => (string) $moneda->nombre,
            'codigo' => (string) $moneda->codigo,
            'simbolo' => (string) $moneda->simbolo,
            'valor_conversion' => (string) $moneda->getRawOriginal('valor_conversion'),
            'activa' => (bool) $moneda->activa,
            'es_base' => $esBase,
        ];

        return $resultado;
    }

    /** @return array<int, array<string, bool|int|string>> */
    private function estadoPersistido(): array
    {
        $resultado = ModeloMoneda::query()
            ->orderBy('id')
            ->get()
            ->map(static fn (ModeloMoneda $moneda): array => [
                'id' => (int) $moneda->id,
                'valor_conversion' => (string) $moneda->getRawOriginal('valor_conversion'),
                'activa' => (bool) $moneda->activa,
                'es_base' => (bool) $moneda->es_base,
            ])
            ->all();

        return $resultado;
    }
}
