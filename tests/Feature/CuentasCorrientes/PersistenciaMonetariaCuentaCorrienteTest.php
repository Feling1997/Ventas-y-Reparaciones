<?php

declare(strict_types=1);

namespace Tests\Feature\CuentasCorrientes;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use Ventas\CuentasCorrientes\Infrastructure\MySQLCuentaCorrienteRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLCuentaCorrienteVentaRepository;

final class PersistenciaMonetariaCuentaCorrienteTest extends TestCase
{
    /** @var int[] */
    private array $ventasTemporales = [];

    /** @var int[] */
    private array $cuentasTemporales = [];

    protected function tearDown(): void
    {
        foreach ($this->cuentasTemporales as $idCuenta) {
            DB::table('cuentas_corrientes_vencidas_leidas')->whereIn(
                'id_cuota',
                DB::table('cuentas_corrientes_cuotas')->where('id_cuenta', $idCuenta)->pluck('id')
            )->delete();
            DB::table('cuentas_corrientes_recibos')->where('id_cuenta', $idCuenta)->delete();
            DB::table('cuentas_corrientes_historial')->where('id_cuenta', $idCuenta)->delete();
            DB::table('ventas_pagos')->where('id_cuenta', $idCuenta)->delete();
            DB::table('cuentas_corrientes_cuotas')->where('id_cuenta', $idCuenta)->delete();
            DB::table('cuentas_corrientes')->where('id', $idCuenta)->delete();
        }

        DB::table('ventas')->whereIn('id', $this->ventasTemporales)->delete();
        parent::tearDown();
    }

    public function test_cuenta_y_cuotas_copian_el_snapshot_usd_de_la_venta(): void
    {
        [$idVenta, $contexto] = $this->crearVentaTemporal('USD');
        $repository = new MySQLCuentaCorrienteVentaRepository(DB::connection()->getPdo());
        $repository->crearCuentaDesdeVenta(
            $idVenta,
            $this->idCliente(),
            'B3.4 USD',
            '100.12345678',
            2,
            '2026-08-15',
            [],
            '100.12345678',
            'Prueba B3.4',
            'TOTAL',
            '0',
            '0',
            'INTERVALO',
            1,
            'MESES',
            null,
            $this->idUsuario()
        );
        $cuenta = DB::table('cuentas_corrientes')->where('id_venta', $idVenta)->first();
        $this->cuentasTemporales[] = (int) $cuenta->id;
        $cuotas = DB::table('cuentas_corrientes_cuotas')->where('id_cuenta', $cuenta->id)->get();

        self::assertSame('USD', $cuenta->moneda_codigo);
        self::assertSame($contexto->simbolo, $cuenta->moneda_simbolo);
        self::assertCount(2, $cuotas);
        self::assertSame('100.123456780000000000000000000000', (string) $cuenta->saldo);
    }

    public function test_pago_parcial_y_recibo_conservan_usd(): void
    {
        [$idCuenta, $idCuota] = $this->crearCuentaConCuota('USD', '100');
        $resultado = (new MySQLCuentaCorrienteRepository(DB::connection()->getPdo()))->registrarPago(
            $idCuenta,
            $idCuota,
            '30',
            'Parcial B3.4',
            $this->idUsuario()
        );
        $cuota = DB::table('cuentas_corrientes_cuotas')->where('id', $idCuota)->first();
        $recibo = DB::table('cuentas_corrientes_recibos')->where('id', $resultado['id_recibo'])->first();

        self::assertTrue($resultado['ok']);
        self::assertSame('70.000000000000000000000000000000', (string) $cuota->saldo_pendiente);
        self::assertSame('USD', $recibo->moneda_codigo);
        self::assertSame('30.000000000000000000000000000000', (string) $recibo->monto);
    }

    public function test_pago_total_impide_un_segundo_cobro(): void
    {
        [$idCuenta, $idCuota] = $this->crearCuentaConCuota('ARS', '100');
        $repository = new MySQLCuentaCorrienteRepository(DB::connection()->getPdo());
        $primero = $repository->registrarPago($idCuenta, $idCuota, '100', 'Total B3.4', $this->idUsuario());
        $segundo = $repository->registrarPago($idCuenta, $idCuota, '100', 'Duplicado B3.4', $this->idUsuario());

        self::assertTrue($primero['ok']);
        self::assertFalse($segundo['ok']);
        self::assertSame(1, DB::table('cuentas_corrientes_recibos')->where('id_cuenta', $idCuenta)->count());
    }

    public function test_excedente_genera_saldo_a_favor_en_la_misma_moneda(): void
    {
        [$idCuenta, $idCuota] = $this->crearCuentaConCuota('USD', '100');
        $repository = new MySQLCuentaCorrienteRepository(DB::connection()->getPdo());
        $resultado = $repository->registrarPago($idCuenta, $idCuota, '150', 'Excedente B3.4', $this->idUsuario());
        $recibo = DB::table('cuentas_corrientes_recibos')->where('id', $resultado['id_recibo'])->first();

        self::assertSame('100.000000000000000000000000000000', $resultado['aplicado']);
        self::assertSame('50.000000000000000000000000000000', $resultado['saldo_favor']);
        self::assertSame('USD', $recibo->moneda_codigo);
        self::assertSame('50.000000000000000000000000000000', (string) $recibo->saldo_favor_generado);
    }

    public function test_saldos_a_favor_del_mismo_cliente_quedan_separados_por_moneda(): void
    {
        [$cuentaArs, $cuotaArs] = $this->crearCuentaConCuota('ARS', '100');
        [$cuentaUsd, $cuotaUsd] = $this->crearCuentaConCuota('USD', '100');
        $repository = new MySQLCuentaCorrienteRepository(DB::connection()->getPdo());
        $repository->registrarPago($cuentaArs, $cuotaArs, '120', 'Favor ARS B3.4', $this->idUsuario());
        $repository->registrarPago($cuentaUsd, $cuotaUsd, '150', 'Favor USD B3.4', $this->idUsuario());
        $saldos = $repository->saldosFavorClientes();
        $cliente = $this->idCliente();

        self::assertArrayHasKey('ARS', $saldos[$cliente]);
        self::assertArrayHasKey('USD', $saldos[$cliente]);
        self::assertNotSame($saldos[$cliente]['ARS'], $saldos[$cliente]['USD']);
    }

    public function test_error_en_persistencia_revierte_cuota_saldo_recibo_e_historial(): void
    {
        [$idCuenta, $idCuota] = $this->crearCuentaConCuota('USD', '100');
        $repository = new MySQLCuentaCorrienteRepository(DB::connection()->getPdo());
        $historialAntes = DB::table('cuentas_corrientes_historial')->where('id_cuenta', $idCuenta)->count();
        $resultado = $repository->registrarPago(
            $idCuenta,
            $idCuota,
            '30',
            str_repeat('R', 500),
            $this->idUsuario()
        );
        $cuota = DB::table('cuentas_corrientes_cuotas')->where('id', $idCuota)->first();
        $cuenta = DB::table('cuentas_corrientes')->where('id', $idCuenta)->first();

        self::assertFalse($resultado['ok']);
        self::assertSame('0.000000000000000000000000000000', (string) $cuota->pagado);
        self::assertSame('100.000000000000000000000000000000', (string) $cuenta->saldo);
        self::assertSame(0, DB::table('cuentas_corrientes_recibos')->where('id_cuenta', $idCuenta)->count());
        self::assertSame($historialAntes, DB::table('cuentas_corrientes_historial')->where('id_cuenta', $idCuenta)->count());
    }

    public function test_resumen_no_suma_importes_de_monedas_distintas(): void
    {
        $this->crearCuentaConCuota('ARS', '100');
        $this->crearCuentaConCuota('USD', '10');
        $resumen = (new MySQLCuentaCorrienteRepository(DB::connection()->getPdo()))->resumenGeneral();
        $codigos = array_column($resumen['saldos'], 'moneda_codigo');

        self::assertContains('ARS', $codigos);
        self::assertContains('USD', $codigos);
        self::assertArrayNotHasKey('saldo', $resumen);
    }

    public function test_vencidas_conservan_snapshot_y_el_badge_cuenta_registros(): void
    {
        [$idCuenta] = $this->crearCuentaConCuota('USD', '10');
        DB::table('cuentas_corrientes_cuotas')->where('id_cuenta', $idCuenta)->update(['vencimiento' => '2020-01-01']);
        $repository = new MySQLCuentaCorrienteRepository(DB::connection()->getPdo());
        $vencidas = $repository->cuentasVencidas($this->idUsuario());
        $encontrada = collect($vencidas)->firstWhere('id_cuenta', $idCuenta);

        self::assertSame('USD', $encontrada['moneda_codigo']);
        self::assertGreaterThanOrEqual(1, $repository->cantidadVencidasNoLeidas($this->idUsuario()));
    }

    /** @return array{0: int, 1: int} */
    private function crearCuentaConCuota(string $codigo, string $importe): array
    {
        [$idVenta] = $this->crearVentaTemporal($codigo);
        $repository = new MySQLCuentaCorrienteVentaRepository(DB::connection()->getPdo());
        $repository->crearCuentaDesdeVenta(
            $idVenta,
            $this->idCliente(),
            'B3.4 '.$codigo,
            $importe,
            1,
            '2026-08-15',
            [],
            $importe,
            'Prueba B3.4',
            'TOTAL',
            '0',
            '0',
            'INTERVALO',
            1,
            'MESES',
            null,
            $this->idUsuario()
        );
        $idCuenta = (int) DB::table('cuentas_corrientes')->where('id_venta', $idVenta)->value('id');
        $idCuota = (int) DB::table('cuentas_corrientes_cuotas')->where('id_cuenta', $idCuenta)->value('id');
        $this->cuentasTemporales[] = $idCuenta;
        $resultado = [$idCuenta, $idCuota];

        return $resultado;
    }

    /** @return array{0: int, 1: object} */
    private function crearVentaTemporal(string $codigo): array
    {
        $moneda = DB::table('monedas')->where('codigo', $codigo)->first();
        $idVenta = (int) DB::table('ventas')->insertGetId([
            'id_cliente' => $this->idCliente(),
            'id_usuario' => $this->idUsuario(),
            'tipo_comprobante' => 97,
            'plan_pago' => 'CUENTA_CORRIENTE',
            'total' => '100.12345678',
            'moneda_id' => $moneda->id,
            'moneda_codigo' => $moneda->codigo,
            'moneda_nombre' => $moneda->nombre,
            'moneda_simbolo' => $moneda->simbolo,
            'moneda_decimales' => $moneda->decimales,
            'moneda_separador_decimal' => $moneda->separador_decimal,
            'moneda_separador_miles' => $moneda->separador_miles,
            'moneda_posicion_simbolo' => $moneda->posicion_simbolo,
        ]);
        $this->ventasTemporales[] = $idVenta;
        $resultado = [$idVenta, $moneda];

        return $resultado;
    }

    private function idCliente(): int
    {
        $id = (int) DB::table('clientes')->orderBy('id')->value('id');

        return $id;
    }

    private function idUsuario(): int
    {
        $id = (int) DB::table('usuarios')->orderBy('id')->value('id');

        return $id;
    }
}
