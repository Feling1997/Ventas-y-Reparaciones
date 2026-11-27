<?php

declare(strict_types=1);

namespace Tests\Feature\CuentasCorrientes;

use Ventas\CuentasCorrientes\UI\Http\Controllers\CuentasCorrientesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\CuentasCorrientes\Infrastructure\MySQLCuentaCorrienteRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLCuentaCorrienteVentaRepository;
use Ventas\CuentasCorrientes\Infrastructure\MySQLSaldoFavorClienteRepository;

final class AnulacionRecibosCuentaCorrienteTest extends TestCase
{
    /** @var int[] */
    private array $ventasTemporales = [];

    /** @var int[] */
    private array $cuentasTemporales = [];

    /** @var int[] */
    private array $recibosTemporales = [];

    protected function tearDown(): void
    {
        DB::table('cuentas_corrientes_recibos')->whereIn('id', $this->recibosTemporales)->delete();

        foreach ($this->cuentasTemporales as $idCuenta) {
            $cuotas = DB::table('cuentas_corrientes_cuotas')
                ->where('id_cuenta', $idCuenta)
                ->pluck('id');
            DB::table('cuentas_corrientes_vencidas_leidas')->whereIn('id_cuota', $cuotas)->delete();
            DB::table('cuentas_corrientes_recibos')->where('id_cuenta', $idCuenta)->delete();
            DB::table('cuentas_corrientes_historial')->where('id_cuenta', $idCuenta)->delete();
            DB::table('ventas_pagos')->where('id_cuenta', $idCuenta)->delete();
            DB::table('cuentas_corrientes_cuotas')->where('id_cuenta', $idCuenta)->delete();
            DB::table('cuentas_corrientes')->where('id', $idCuenta)->delete();
        }

        DB::table('ventas')->whereIn('id', $this->ventasTemporales)->delete();
        parent::tearDown();
    }

    public function test_anula_pago_parcial_y_rechaza_doble_anulacion(): void
    {
        [$idCuenta, $idCuota] = $this->crearCuentaConCuota('ARS', '100');
        $repository = $this->repository();
        $pago = $repository->registrarPago(
            $idCuenta,
            $idCuota,
            '30',
            'Pago parcial para anular',
            $this->idUsuario()
        );
        $primera = $repository->anularRecibo(
            (int) $pago['id_recibo'],
            'Cobro ingresado por error',
            $this->idUsuario()
        );
        $segunda = $repository->anularRecibo(
            (int) $pago['id_recibo'],
            'Segundo intento',
            $this->idUsuario()
        );
        $cuota = DB::table('cuentas_corrientes_cuotas')->where('id', $idCuota)->first();
        $cuenta = DB::table('cuentas_corrientes')->where('id', $idCuenta)->first();
        $recibo = DB::table('cuentas_corrientes_recibos')->where('id', $pago['id_recibo'])->first();

        self::assertTrue($primera['ok']);
        self::assertFalse($segunda['ok']);
        self::assertSame('El recibo ya se encuentra anulado.', $segunda['error']);
        self::assertSame('0.000000000000000000000000000000', (string) $cuota->pagado);
        self::assertSame('100.000000000000000000000000000000', (string) $cuota->saldo_pendiente);
        self::assertSame('100.000000000000000000000000000000', (string) $cuenta->saldo);
        self::assertSame('ABIERTA', $cuenta->estado);
        self::assertSame('ANULADO', $recibo->estado);
        self::assertSame('Cobro ingresado por error', $recibo->motivo_anulacion);
        self::assertSame(1, DB::table('ventas_pagos')->where('id', $recibo->id_pago)->count());
        self::assertSame(1, DB::table('cuentas_corrientes_historial')
            ->where('id_cuenta', $idCuenta)
            ->where('evento', 'ANULACION_RECIBO')
            ->count());
    }

    public function test_anula_pago_total_y_reabre_cuenta_y_cuota(): void
    {
        [$idCuenta, $idCuota] = $this->crearCuentaConCuota('ARS', '100');
        $repository = $this->repository();
        $pago = $repository->registrarPago($idCuenta, $idCuota, '100', 'Pago total', $this->idUsuario());
        $resultado = $repository->anularRecibo(
            (int) $pago['id_recibo'],
            'Anulación total controlada',
            $this->idUsuario()
        );
        $cuota = DB::table('cuentas_corrientes_cuotas')->where('id', $idCuota)->first();
        $cuenta = DB::table('cuentas_corrientes')->where('id', $idCuenta)->first();

        self::assertTrue($resultado['ok']);
        self::assertSame('PENDIENTE', $cuota->estado);
        self::assertNull($cuota->pagado_en);
        self::assertSame('100.000000000000000000000000000000', (string) $cuenta->saldo);
        self::assertSame('ABIERTA', $cuenta->estado);
    }

    public function test_anular_un_recibo_no_modifica_otro_pago_de_la_misma_cuota(): void
    {
        [$idCuenta, $idCuota] = $this->crearCuentaConCuota('ARS', '100');
        $repository = $this->repository();
        $primero = $repository->registrarPago($idCuenta, $idCuota, '30', 'Recibo A', $this->idUsuario());
        $segundo = $repository->registrarPago($idCuenta, $idCuota, '20', 'Recibo B', $this->idUsuario());
        $resultado = $repository->anularRecibo(
            (int) $primero['id_recibo'],
            'Anular solamente A',
            $this->idUsuario()
        );
        $cuota = DB::table('cuentas_corrientes_cuotas')->where('id', $idCuota)->first();
        $cuenta = DB::table('cuentas_corrientes')->where('id', $idCuenta)->first();
        $reciboSegundo = DB::table('cuentas_corrientes_recibos')
            ->where('id', $segundo['id_recibo'])
            ->first();

        self::assertTrue($resultado['ok']);
        self::assertSame('20.000000000000000000000000000000', (string) $cuota->pagado);
        self::assertSame('80.000000000000000000000000000000', (string) $cuota->saldo_pendiente);
        self::assertSame('80.000000000000000000000000000000', (string) $cuenta->saldo);
        self::assertSame('VIGENTE', $reciboSegundo->estado);
    }

    public function test_saldo_a_favor_no_utilizado_se_revierte_en_su_moneda(): void
    {
        [$idCuenta, $idCuota] = $this->crearCuentaConCuota('USD', '100');
        $repository = $this->repository();
        $pago = $repository->registrarPago($idCuenta, $idCuota, '150', 'Excedente USD', $this->idUsuario());
        $saldoRepository = new MySQLSaldoFavorClienteRepository(DB::connection()->getPdo());

        self::assertSame(
            '50.000000000000000000000000000000',
            $saldoRepository->obtenerSaldoFavorCliente($this->idCliente(), 'USD')
        );

        $resultado = $repository->anularRecibo(
            (int) $pago['id_recibo'],
            'Revertir excedente USD',
            $this->idUsuario()
        );
        $recibo = DB::table('cuentas_corrientes_recibos')->where('id', $pago['id_recibo'])->first();

        self::assertTrue($resultado['ok']);
        self::assertSame('USD', $recibo->moneda_codigo);
        self::assertSame('0.000000000000000000000000000000', $saldoRepository->obtenerSaldoFavorCliente($this->idCliente(), 'USD'));
    }

    public function test_bloquea_anulacion_si_el_saldo_a_favor_tuvo_consumo_posterior(): void
    {
        [$idCuenta, $idCuota] = $this->crearCuentaConCuota('ARS', '100');
        $repository = $this->repository();
        $pago = $repository->registrarPago($idCuenta, $idCuota, '150', 'Excedente ARS', $this->idUsuario());
        $recibo = DB::table('cuentas_corrientes_recibos')->where('id', $pago['id_recibo'])->first();
        $idAplicacion = (int) DB::table('cuentas_corrientes_recibos')->insertGetId([
            'id_cuenta' => null,
            'id_cliente' => $this->idCliente(),
            'tipo' => 'APLICACION',
            'monto' => '10',
            'forma_pago' => 'saldo_favor',
            'observacion' => 'Aplicación posterior controlada',
            'estado' => 'VIGENTE',
            'moneda_id' => $recibo->moneda_id,
            'moneda_codigo' => $recibo->moneda_codigo,
            'moneda_nombre' => $recibo->moneda_nombre,
            'moneda_simbolo' => $recibo->moneda_simbolo,
            'moneda_decimales' => $recibo->moneda_decimales,
            'moneda_separador_decimal' => $recibo->moneda_separador_decimal,
            'moneda_separador_miles' => $recibo->moneda_separador_miles,
            'moneda_posicion_simbolo' => $recibo->moneda_posicion_simbolo,
        ]);
        $this->recibosTemporales[] = $idAplicacion;
        $resultado = $repository->anularRecibo(
            (int) $pago['id_recibo'],
            'Intento con saldo consumido',
            $this->idUsuario()
        );
        $reciboActual = DB::table('cuentas_corrientes_recibos')->where('id', $pago['id_recibo'])->first();
        $cuenta = DB::table('cuentas_corrientes')->where('id', $idCuenta)->first();

        self::assertFalse($resultado['ok']);
        self::assertSame(
            'No se puede anular este recibo porque el saldo a favor generado ya fue utilizado posteriormente.',
            $resultado['error']
        );
        self::assertSame('VIGENTE', $reciboActual->estado);
        self::assertSame('0.000000000000000000000000000000', (string) $cuenta->saldo);
    }

    public function test_listado_ajax_usa_snapshot_y_formato_venta_numero(): void
    {
        [$idCuenta, $idCuota, $idVenta] = $this->crearCuentaConCuota('USD', '100');
        $pago = $this->repository()->registrarPago(
            $idCuenta,
            $idCuota,
            '25',
            'Recibo listado USD',
            $this->idUsuario()
        );
        $request = Request::create(
            '/cuentas-corrientes/recibos?q='.(int) $pago['id_recibo'].'&sort=numero&direction=asc',
            'GET'
        );
        $request->headers->set('X-Requested-With', 'XMLHttpRequest');
        $request->setLaravelSession(app('session')->driver());
        app()->instance('request', $request);
        /** @var Container $container */
        $container = app(Container::class);
        $response = (new CuentasCorrientesController)->recibos($request, $container);
        $contenido = html_entity_decode((string) $response->getContent());

        self::assertStringContainsString('Nº '.$idVenta, $contenido);
        self::assertStringNotContainsString('Venta Nº '.$idVenta, $contenido);
        self::assertStringContainsString('USD', $contenido);
        self::assertStringContainsString('Vigente', $contenido);
        self::assertStringContainsString('data-comprobante-url', $contenido);
        self::assertStringContainsString('data-imprimir-recibo', $contenido);
        self::assertStringContainsString('data-anular-recibo', $contenido);
        self::assertStringNotContainsString('<html', strtolower($contenido));
    }

    public function test_menu_y_operacion_no_utilizan_eliminacion_fisica(): void
    {
        $layout = (string) file_get_contents(base_path('src/Core/UI/Views/layouts/app.blade.php'));
        $repository = (string) file_get_contents(
            base_path('src/CuentasCorrientes/Infrastructure/MySQLCuentaCorrienteRepository.php')
        );
        $rutaListado = Route::getRoutes()->getByName('cuentas-corrientes.recibos');
        $rutaAnulacion = Route::getRoutes()->getByName('cuentas-corrientes.recibos.anular');

        self::assertStringNotContainsString("['label' => 'Alertas', 'url' => url('/stock')", $layout);
        self::assertStringContainsString("['label' => 'Recibos'", $layout);
        self::assertStringNotContainsString('DELETE FROM cuentas_corrientes_recibos', strtoupper($repository));
        self::assertSame(['GET', 'HEAD'], $rutaListado?->methods());
        self::assertSame(['PATCH'], $rutaAnulacion?->methods());
    }

    private function repository(): MySQLCuentaCorrienteRepository
    {
        $repository = new MySQLCuentaCorrienteRepository(DB::connection()->getPdo());

        return $repository;
    }

    /** @return array{0: int, 1: int, 2: int} */
    private function crearCuentaConCuota(string $codigo, string $importe): array
    {
        [$idVenta] = $this->crearVentaTemporal($codigo);
        $repository = new MySQLCuentaCorrienteVentaRepository(DB::connection()->getPdo());
        $repository->crearCuentaDesdeVenta(
            $idVenta,
            $this->idCliente(),
            'Recibos '.$codigo,
            $importe,
            1,
            '2026-08-22',
            [],
            $importe,
            'Prueba de anulación',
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
        $resultado = [$idCuenta, $idCuota, $idVenta];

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
            'total' => '100',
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
