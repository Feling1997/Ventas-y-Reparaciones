<?php

declare(strict_types=1);

namespace Tests\Feature\Monedas;

use App\Models\Moneda as ModeloMoneda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;
use Ventas\Monedas\Application\ConversorMonedas;
use Ventas\Monedas\Application\FormateadorMoneda;
use Ventas\Monedas\Application\ListarMonedasActivas;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;

final class IntegracionProductosStockMonedasTest extends TestCase
{
    use DatabaseTransactions;

    public function test_lista_solo_activas_con_la_principal_primero(): void
    {
        $modeloInactivo = ModeloMoneda::query()
            ->where('es_base', false)
            ->firstOrFail();
        $modeloInactivo->forceFill(['activa' => false])->save();
        $casoUso = new ListarMonedasActivas(new EloquentMonedaRepository);
        $monedas = $casoUso->ejecutar();
        $ids = array_map(
            static fn (Moneda $moneda): ?int => $moneda->id(),
            $monedas
        );

        self::assertNotEmpty($monedas);
        self::assertTrue($monedas[0]->esBase());
        self::assertTrue($monedas[0]->activa());
        self::assertNotContains((int) $modeloInactivo->id, $ids);
    }

    public function test_convierte_cualquier_moneda_configurada_a_la_principal(): void
    {
        $repositorio = new EloquentMonedaRepository;
        $conversor = new ConversorMonedas($repositorio);
        $origen = ModeloMoneda::query()
            ->where('es_base', false)
            ->where('activa', true)
            ->firstOrFail();
        $valorConversion = (string) $origen->getRawOriginal('valor_conversion');
        $esperado = bcmul('2', $valorConversion, 30);
        $resultado = $conversor->convertirAPrincipal('2', (string) $origen->codigo);

        self::assertSame($esperado, $resultado);
    }

    public function test_formatea_con_simbolo_y_decimales_de_la_moneda_principal(): void
    {
        $repositorio = new EloquentMonedaRepository;
        $formateador = new FormateadorMoneda($repositorio);
        $principal = $repositorio->obtenerPrincipal();
        $resultado = $formateador->formatearPrincipal('1234.5678');

        self::assertInstanceOf(Moneda::class, $principal);
        self::assertSame($principal->simbolo().' 1.234,57', $resultado);
    }
}
