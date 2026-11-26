<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Infrastructure;

use PDO;
use Ventas\CuentasCorrientes\Domain\Repositorios\SaldoFavorClienteRepository;
use Ventas\Ventas\Domain\Servicios\CalculadoraImportesVenta;

final class MySQLSaldoFavorClienteRepository implements SaldoFavorClienteRepository
{
    private CalculadoraImportesVenta $calculadoraImportes;

    public function __construct(private readonly PDO $pdo, ?CalculadoraImportesVenta $calculadoraImportes = null)
    {
        $this->calculadoraImportes = $calculadoraImportes ?? new CalculadoraImportesVenta;
    }

    public function obtenerSaldoFavorCliente(int $idCliente, string $codigoMoneda = ''): string
    {
        $saldo = '0';

        if ($idCliente > 0) {
            $codigo = $codigoMoneda !== '' ? strtoupper($codigoMoneda) : $this->obtenerCodigoMonedaPrincipal();
            $statement = $this->pdo->prepare(
                "SELECT COALESCE(SUM(CASE
                    WHEN tipo = 'ANTICIPO' THEN monto
                    WHEN tipo = 'PAGO_CUENTA' THEN saldo_favor_generado
                    WHEN tipo = 'APLICACION' THEN -monto
                    ELSE 0
                 END), 0) AS saldo
                 FROM cuentas_corrientes_recibos
                 WHERE id_cliente = ? AND moneda_codigo = ? AND estado = 'VIGENTE'"
            );
            $statement->execute([$idCliente, $codigo]);
            $fila = $statement->fetch();
            $saldoCalculado = (string) ($fila['saldo'] ?? '0');
            $saldo = $this->calculadoraImportes->comparar($saldoCalculado, '0') === -1 ? '0' : $saldoCalculado;
        }

        return $saldo;
    }

    public function obtenerSaldosFavorClientes(): array
    {
        $saldos = [];
        $statement = $this->pdo->prepare(
            "SELECT id_cliente, moneda_codigo,
                    COALESCE(SUM(CASE
                        WHEN tipo = 'ANTICIPO' THEN monto
                        WHEN tipo = 'PAGO_CUENTA' THEN saldo_favor_generado
                        WHEN tipo = 'APLICACION' THEN -monto
                        ELSE 0
                    END), 0) AS saldo
             FROM cuentas_corrientes_recibos
             WHERE id_cliente IS NOT NULL AND tipo IN ('ANTICIPO', 'PAGO_CUENTA', 'APLICACION')
               AND estado = 'VIGENTE'
             GROUP BY id_cliente, moneda_codigo
             HAVING saldo > 0.00001"
        );
        $statement->execute();
        $filas = $statement->fetchAll(PDO::FETCH_ASSOC);

        foreach ($filas as $fila) {
            $saldos[(int) $fila['id_cliente']][(string) $fila['moneda_codigo']] = (string) $fila['saldo'];
        }

        return $saldos;
    }

    private function obtenerCodigoMonedaPrincipal(): string
    {
        $statement = $this->pdo->query("SELECT codigo FROM monedas WHERE es_base = 1 AND activa = 1 LIMIT 1");
        $fila = $statement ? $statement->fetch() : false;
        $codigo = is_array($fila) ? (string) ($fila['codigo'] ?? '') : '';

        return $codigo;
    }
}
