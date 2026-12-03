<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Infrastructure;

use PDO;
use Ventas\CuentasCorrientes\Domain\Repositorios\CrearCuentaCorrienteVentaRepository;
use Ventas\CuentasCorrientes\Domain\Repositorios\MonedaCuentaCorrienteVentaRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class MySQLCuentaCorrienteVentaRepository implements CrearCuentaCorrienteVentaRepository, MonedaCuentaCorrienteVentaRepository
{
    private CalculadoraImportesVenta $calculadoraImportes;

    public function __construct(private readonly PDO $pdo, ?CalculadoraImportesVenta $calculadoraImportes = null)
    {
        $this->calculadoraImportes = $calculadoraImportes ?? new CalculadoraImportesVenta;
    }

    public function crearCuentaDesdeVenta(
        int $idVenta,
        int $idCliente,
        string $concepto,
        string $saldo,
        int $cantidadCuotas,
        string $primerVencimiento,
        array $cuotas,
        string $importeFinanciado,
        string $observaciones,
        string $tipoInteres,
        string $porcentajeInteres,
        string $importeInteres,
        string $modalidadVencimiento,
        int $intervaloCantidad,
        string $intervaloUnidad,
        ?int $diaFijo,
        int $idUsuario
    ): void {
        if ($idVenta > 0 && $idCliente > 0 && $this->calculadoraImportes->comparar($saldo, '0') === 1 && $cantidadCuotas > 0) {
            $gestionaTransaccion = ! $this->pdo->inTransaction();

            try {
                if ($gestionaTransaccion) {
                    $this->pdo->beginTransaction();
                }

                $statementContexto = $this->pdo->prepare(
                    'SELECT moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales,
                            moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo
                     FROM ventas
                     WHERE id = ?
                     LIMIT 1
                     FOR UPDATE'
                );
                $statementContexto->execute([$idVenta]);
                $contexto = $statementContexto->fetch();

                if (! is_array($contexto)) {
                    throw new \RuntimeException('No se encontro el contexto monetario historico de la venta.');
                }

                $statementCuenta = $this->pdo->prepare(
                    'INSERT INTO cuentas_corrientes
                        (id_cliente, id_venta, concepto, importe_financiado, importe_interes, saldo_inicial,
                         total, saldo, fecha_inicio, observaciones, tipo_interes, porcentaje_interes,
                         modalidad_vencimiento, intervalo_cantidad, intervalo_unidad, dia_fijo, id_usuario,
                         moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales,
                         moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $statementCuenta->execute([
                    $idCliente,
                    $idVenta,
                    $concepto,
                    $importeFinanciado,
                    $importeInteres,
                    $saldo,
                    $saldo,
                    $saldo,
                    $primerVencimiento,
                    $observaciones,
                    $tipoInteres,
                    $porcentajeInteres,
                    $modalidadVencimiento,
                    $intervaloCantidad,
                    $intervaloUnidad,
                    $diaFijo,
                    $idUsuario,
                    $contexto['moneda_id'],
                    $contexto['moneda_codigo'],
                    $contexto['moneda_nombre'],
                    $contexto['moneda_simbolo'],
                    $contexto['moneda_decimales'],
                    $contexto['moneda_separador_decimal'],
                    $contexto['moneda_separador_miles'],
                    $contexto['moneda_posicion_simbolo'],
                ]);
                $idCuenta = (int) $this->pdo->lastInsertId();
                $monto = $this->calculadoraImportes->dividir($saldo, (string) $cantidadCuotas, 30);
                $acumulado = '0';
                $fecha = new \DateTime($primerVencimiento);
                $statementCuota = $this->pdo->prepare('INSERT INTO cuentas_corrientes_cuotas (id_cuenta, numero, vencimiento, monto, saldo_pendiente, estado) VALUES (?, ?, ?, ?, ?, ?)');

                for ($i = 1; $i <= $cantidadCuotas; $i++) {
                    $datosCuota = (array) ($cuotas[$i - 1] ?? []);
                    $montoCuota = (string) ($datosCuota['monto'] ?? $monto);

                    if ($i === $cantidadCuotas && ! isset($datosCuota['monto'])) {
                        $montoCuota = $this->calculadoraImportes->sumar($saldo, '-'.$acumulado, 30);
                    }

                    $acumulado = $this->calculadoraImportes->sumar($acumulado, $montoCuota, 30);
                    $vencimiento = trim((string) ($datosCuota['vencimiento'] ?? ''));
                    $statementCuota->execute([$idCuenta, $i, $vencimiento !== '' ? $vencimiento : $fecha->format('Y-m-d'), $montoCuota, $montoCuota, 'PENDIENTE']);
                    $fecha->modify('+1 month');
                }

                $this->pdo->prepare(
                    "INSERT INTO cuentas_corrientes_historial
                        (id_cuenta, evento, importe, saldo_anterior, saldo_nuevo, id_usuario, observacion)
                     VALUES (?, 'APERTURA', ?, 0, ?, ?, ?)"
                )->execute([$idCuenta, $saldo, $saldo, $idUsuario, $observaciones]);

                if ($gestionaTransaccion) {
                    $this->pdo->commit();
                }
            } catch (\Throwable $throwable) {
                if ($gestionaTransaccion && $this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                throw $throwable;
            }
        }
    }

    public function copiarMonedaDeVenta(int $idVenta): void
    {
        $statement = $this->pdo->prepare(
            'UPDATE cuentas_corrientes cc
             INNER JOIN ventas v ON v.id = cc.id_venta
             SET cc.moneda_id = v.moneda_id,
                 cc.moneda_codigo = v.moneda_codigo,
                 cc.moneda_nombre = v.moneda_nombre,
                 cc.moneda_simbolo = v.moneda_simbolo,
                 cc.moneda_decimales = v.moneda_decimales,
                 cc.moneda_separador_decimal = v.moneda_separador_decimal,
                 cc.moneda_separador_miles = v.moneda_separador_miles,
                 cc.moneda_posicion_simbolo = v.moneda_posicion_simbolo
             WHERE cc.id_venta = ?'
        );
        $statement->execute([$idVenta]);
    }
}
