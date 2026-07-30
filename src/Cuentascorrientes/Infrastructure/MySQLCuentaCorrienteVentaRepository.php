<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Infrastructure;

use PDO;
use Ventas\CuentasCorrientes\Domain\Repositorios\CrearCuentaCorrienteVentaRepository;

final class MySQLCuentaCorrienteVentaRepository implements CrearCuentaCorrienteVentaRepository
{
    public function __construct(private readonly PDO $pdo) {}

    public function crearCuentaDesdeVenta(
        int $idVenta,
        int $idCliente,
        string $concepto,
        float $saldo,
        int $cantidadCuotas,
        string $primerVencimiento,
        array $cuotas,
        float $importeFinanciado,
        string $observaciones,
        string $tipoInteres,
        float $porcentajeInteres,
        float $importeInteres,
        string $modalidadVencimiento,
        int $intervaloCantidad,
        string $intervaloUnidad,
        ?int $diaFijo,
        int $idUsuario
    ): void {
        if ($idVenta > 0 && $idCliente > 0 && $saldo > 0 && $cantidadCuotas > 0) {
            $gestionaTransaccion = ! $this->pdo->inTransaction();

            try {
                if ($gestionaTransaccion) {
                    $this->pdo->beginTransaction();
                }

                $statementCuenta = $this->pdo->prepare(
                    'INSERT INTO cuentas_corrientes
                        (id_cliente, id_venta, concepto, importe_financiado, importe_interes, saldo_inicial, total, saldo, fecha_inicio, observaciones, tipo_interes, porcentaje_interes, modalidad_vencimiento, intervalo_cantidad, intervalo_unidad, dia_fijo, id_usuario)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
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
                ]);
                $idCuenta = (int) $this->pdo->lastInsertId();
                $monto = round($saldo / $cantidadCuotas, 2);
                $fecha = new \DateTime($primerVencimiento);
                $statementCuota = $this->pdo->prepare('INSERT INTO cuentas_corrientes_cuotas (id_cuenta, numero, vencimiento, monto, saldo_pendiente, estado) VALUES (?, ?, ?, ?, ?, ?)');

                for ($i = 1; $i <= $cantidadCuotas; $i++) {
                    $datosCuota = (array) ($cuotas[$i - 1] ?? []);
                    $montoCuota = (float) ($datosCuota['monto'] ?? ($i === $cantidadCuotas ? round($saldo - ($monto * ($cantidadCuotas - 1)), 2) : $monto));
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
}
