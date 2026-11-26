<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Infrastructure;

use PDO;
use RuntimeException;
use Ventas\CuentasCorrientes\Domain\Repositorios\AplicarSaldoFavorRepository;
use Ventas\CuentasCorrientes\Domain\Repositorios\SaldoFavorClienteRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class MySQLAplicarSaldoFavorRepository implements AplicarSaldoFavorRepository
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly SaldoFavorClienteRepository $saldoFavorClienteRepository,
        private ?CalculadoraImportesVenta $calculadoraImportes = null
    ) {
        $this->calculadoraImportes ??= new CalculadoraImportesVenta;
    }

    public function aplicarSaldoFavorVenta(int $idCliente, int $idVenta, string $importe): void
    {
        if ($idCliente > 0 && $idVenta > 0 && $this->calculadoraImportes->comparar($importe, '0') === 1) {
            try {
                $this->pdo->beginTransaction();
                $statementContexto = $this->pdo->prepare(
                    'SELECT moneda_id, moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales,
                            moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo
                     FROM ventas WHERE id = ? AND id_cliente = ? LIMIT 1 FOR UPDATE'
                );
                $statementContexto->execute([$idVenta, $idCliente]);
                $contexto = $statementContexto->fetch();

                if (! is_array($contexto)) {
                    throw new RuntimeException('No se encontro el contexto monetario de la venta.');
                }

                $saldo = $this->saldoFavorClienteRepository->obtenerSaldoFavorCliente(
                    $idCliente,
                    (string) $contexto['moneda_codigo']
                );

                if ($this->calculadoraImportes->comparar($saldo, $importe) === -1) {
                    throw new RuntimeException('Saldo a favor insuficiente.');
                }

                $observacion = 'Aplicado a Venta Nº ' . $idVenta;
                $statement = $this->pdo->prepare(
                    "INSERT INTO cuentas_corrientes_recibos
                        (id_cuenta, id_cliente, tipo, monto, forma_pago, observacion, moneda_id,
                         moneda_codigo, moneda_nombre, moneda_simbolo, moneda_decimales,
                         moneda_separador_decimal, moneda_separador_miles, moneda_posicion_simbolo)
                     VALUES (NULL, ?, 'APLICACION', ?, 'saldo_favor', ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                );
                $statement->execute([
                    $idCliente,
                    $importe,
                    $observacion,
                    $contexto['moneda_id'],
                    $contexto['moneda_codigo'],
                    $contexto['moneda_nombre'],
                    $contexto['moneda_simbolo'],
                    $contexto['moneda_decimales'],
                    $contexto['moneda_separador_decimal'],
                    $contexto['moneda_separador_miles'],
                    $contexto['moneda_posicion_simbolo'],
                ]);
                $this->pdo->commit();
            } catch (\Throwable $throwable) {
                if ($this->pdo->inTransaction()) {
                    $this->pdo->rollBack();
                }

                throw $throwable;
            }
        }
    }
}
