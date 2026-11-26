<?php

declare(strict_types=1);

namespace Tests\Feature\Monedas;

use App\Models\Moneda as ModeloMoneda;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Valores\ContextoMonetario;
use Ventas\Monedas\Infrastructure\EloquentMonedaRepository;

final class ContextoMonetarioHistoricoTest extends TestCase
{
    use DatabaseTransactions;

    public function test_obtiene_una_fotografia_completa_de_la_moneda_principal(): void
    {
        $casoUso = new ObtenerContextoMonedaPrincipal(new EloquentMonedaRepository);
        $principal = ModeloMoneda::query()->where('es_base', true)->firstOrFail();
        $contexto = $casoUso->ejecutar();

        self::assertSame((int) $principal->id, $contexto->monedaId());
        self::assertSame((string) $principal->codigo, $contexto->codigo());
        self::assertSame((string) $principal->nombre, $contexto->nombre());
        self::assertSame((string) $principal->simbolo, $contexto->simbolo());
        self::assertSame((int) $principal->decimales, $contexto->decimales());
        self::assertSame((string) $principal->separador_decimal, $contexto->separadorDecimal());
        self::assertSame((string) $principal->separador_miles, $contexto->separadorMiles());
        self::assertSame((string) $principal->posicion_simbolo, $contexto->posicionSimbolo());
    }

    public function test_reconstruye_el_contexto_solo_desde_la_fotografia_persistida(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $contexto = ContextoMonetario::desdeDatosPersistidos($this->contextoArsPersistido());
        $consultas = DB::getQueryLog();

        self::assertSame([], $consultas);
        self::assertSame('ARS', $contexto->codigo());
        self::assertSame('Peso argentino', $contexto->nombre());
        self::assertSame('$', $contexto->simbolo());
        self::assertSame(2, $contexto->decimales());
        self::assertSame(',', $contexto->separadorDecimal());
        self::assertSame('.', $contexto->separadorMiles());
        self::assertSame('antes', $contexto->posicionSimbolo());
    }

    public function test_no_deja_documentos_historicos_sin_contexto(): void
    {
        $tablas = [
            'ventas',
            'presupuestos',
            'cuentas_corrientes',
            'cuentas_corrientes_recibos',
            'historial_precios',
        ];

        foreach ($tablas as $tabla) {
            $cantidad = DB::table($tabla)->count();
            $sinContexto = DB::table($tabla)->whereNull('moneda_codigo')->count();

            self::assertGreaterThan(0, $cantidad, $tabla);
            self::assertSame(0, $sinContexto, $tabla);
        }
    }

    public function test_conserva_los_importes_de_control_despues_del_backfill(): void
    {
        $saldoControl = '9876.543210987654321098765432109876';
        $idCliente = (int) DB::table('clientes')->orderBy('id')->value('id');

        self::assertGreaterThan(0, $idCliente);

        $idCuenta = (int) DB::table('cuentas_corrientes')->insertGetId([
            'id_cliente' => $idCliente,
            'id_venta' => null,
            'concepto' => 'Control transaccional del backfill monetario',
            'importe_financiado' => $saldoControl,
            'importe_interes' => '0',
            'saldo_inicial' => $saldoControl,
            'total' => $saldoControl,
            'saldo' => $saldoControl,
            'fecha_inicio' => '2026-08-09',
            'observaciones' => '',
            'estado' => 'ABIERTA',
        ]);
        $saldoAntes = (string) DB::table('cuentas_corrientes')->where('id', $idCuenta)->value('saldo');
        $migracion = require database_path('migrations/2026_08_09_000001_add_historical_currency_context.php');
        $metodoBackfill = new \ReflectionMethod($migracion, 'completarContextoHistorico');
        $metodoBackfill->setAccessible(true);
        $metodoBackfill->invoke($migracion);
        $cuentaControl = DB::table('cuentas_corrientes')->where('id', $idCuenta)->first();
        $controles = [
            ['tabla' => 'ventas', 'id' => 31, 'campo' => 'total', 'importe' => '2250.00'],
            ['tabla' => 'presupuestos', 'id' => 2, 'campo' => 'total', 'importe' => '225.00'],
            ['tabla' => 'cuentas_corrientes_recibos', 'id' => 9, 'campo' => 'monto', 'importe' => '287.50'],
            ['tabla' => 'historial_precios', 'id' => 3005, 'campo' => 'precio_nuevo', 'importe' => '1500.00'],
        ];

        self::assertNotNull($cuentaControl);
        self::assertSame(0, bccomp($saldoAntes, (string) $cuentaControl->saldo, 30));
        self::assertSame('ARS', (string) $cuentaControl->moneda_codigo);
        self::assertSame('$', (string) $cuentaControl->moneda_simbolo);
        self::assertSame(2, (int) $cuentaControl->moneda_decimales);

        foreach ($controles as $control) {
            $registro = DB::table($control['tabla'])->where('id', $control['id'])->first();

            self::assertNotNull($registro);
            self::assertSame(0, bccomp($control['importe'], (string) $registro->{$control['campo']}, 30));
            self::assertSame('ARS', (string) $registro->moneda_codigo);
            self::assertSame('$', (string) $registro->moneda_simbolo);
            self::assertSame(2, (int) $registro->moneda_decimales);
        }
    }

    public function test_cambiar_la_principal_no_modifica_el_contexto_de_una_venta(): void
    {
        $venta = DB::table('ventas')->orderBy('id')->firstOrFail();
        $contextoAnterior = ContextoMonetario::desdeDatosPersistidos((array) $venta)->aDatosPersistencia();
        $otraMoneda = ModeloMoneda::query()->where('codigo', '<>', 'ARS')->where('activa', true)->firstOrFail();
        ModeloMoneda::query()->update(['es_base' => false]);
        $otraMoneda->forceFill(['es_base' => true])->save();
        $ventaPosterior = DB::table('ventas')->where('id', $venta->id)->firstOrFail();
        $contextoPosterior = ContextoMonetario::desdeDatosPersistidos((array) $ventaPosterior)->aDatosPersistencia();

        self::assertSame($contextoAnterior, $contextoPosterior);
    }

    public function test_editar_el_formato_de_ars_no_modifica_el_contexto_historico(): void
    {
        $venta = DB::table('ventas')->orderBy('id')->firstOrFail();
        $ars = ModeloMoneda::query()->where('codigo', 'ARS')->firstOrFail();
        $ars->forceFill([
            'nombre' => 'Peso modificado',
            'simbolo' => 'AR$',
            'decimales' => 3,
            'separador_decimal' => '.',
            'separador_miles' => ',',
            'posicion_simbolo' => 'despues',
        ])->save();
        $ventaPosterior = DB::table('ventas')->where('id', $venta->id)->firstOrFail();

        self::assertSame('Peso argentino', (string) $ventaPosterior->moneda_nombre);
        self::assertSame('$', (string) $ventaPosterior->moneda_simbolo);
        self::assertSame(2, (int) $ventaPosterior->moneda_decimales);
        self::assertSame(',', (string) $ventaPosterior->moneda_separador_decimal);
        self::assertSame('.', (string) $ventaPosterior->moneda_separador_miles);
        self::assertSame('antes', (string) $ventaPosterior->moneda_posicion_simbolo);
    }

    public function test_detalles_cuotas_y_pagos_heredan_sin_duplicar_columnas(): void
    {
        $tablasHeredadas = [
            'detalle_venta',
            'detalle_presupuesto',
            'cuentas_corrientes_cuotas',
            'ventas_pagos',
            'cuentas_corrientes_historial',
        ];

        foreach ($tablasHeredadas as $tabla) {
            self::assertFalse(Schema::hasColumn($tabla, 'moneda_codigo'), $tabla);
        }

        $detalle = DB::table('detalle_venta AS detalle')
            ->join('ventas AS venta', 'venta.id', '=', 'detalle.id_venta')
            ->select('detalle.id', 'venta.moneda_codigo', 'venta.moneda_nombre', 'venta.moneda_simbolo',
                'venta.moneda_decimales', 'venta.moneda_separador_decimal', 'venta.moneda_separador_miles',
                'venta.moneda_posicion_simbolo', 'venta.moneda_id')
            ->firstOrFail();
        $contexto = ContextoMonetario::desdeDatosPersistidos((array) $detalle);

        self::assertSame('ARS', $contexto->codigo());
    }

    public function test_una_lista_reconstruye_contextos_sin_consultas_n_mas_uno(): void
    {
        DB::enableQueryLog();
        DB::flushQueryLog();
        $ventas = DB::table('ventas')->select([
            'moneda_id',
            'moneda_codigo',
            'moneda_nombre',
            'moneda_simbolo',
            'moneda_decimales',
            'moneda_separador_decimal',
            'moneda_separador_miles',
            'moneda_posicion_simbolo',
        ])->get();
        $contextos = $ventas->map(
            static fn (object $venta): ContextoMonetario => ContextoMonetario::desdeDatosPersistidos((array) $venta)
        );
        $consultas = DB::getQueryLog();

        self::assertCount(1, $consultas);
        self::assertCount($ventas->count(), $contextos);
    }

    /** @return array<string, int|string> */
    private function contextoArsPersistido(): array
    {
        $datos = [
            'moneda_id' => 1,
            'moneda_codigo' => 'ARS',
            'moneda_nombre' => 'Peso argentino',
            'moneda_simbolo' => '$',
            'moneda_decimales' => 2,
            'moneda_separador_decimal' => ',',
            'moneda_separador_miles' => '.',
            'moneda_posicion_simbolo' => 'antes',
        ];

        return $datos;
    }
}
