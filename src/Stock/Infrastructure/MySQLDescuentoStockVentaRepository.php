<?php

declare(strict_types=1);

namespace Ventas\Stock\Infrastructure;

use PDO;
use PDOStatement;
use Ventas\Stock\Domain\Repositorios\DescuentoStockVentaRepository;

final class MySQLDescuentoStockVentaRepository implements DescuentoStockVentaRepository
{
    private ?PDOStatement $statementStock = null;

    private ?PDOStatement $statementDescuento = null;

    public function __construct(private readonly PDO $pdo)
    {
    }

    public function descontar(int $idStock, float $consumo, bool $controlarStock, int $idProducto): string
    {
        $error = '';
        $this->statementStock ??= $this->pdo->prepare('SELECT id, cantidad FROM stock WHERE id = ? LIMIT 1 FOR UPDATE');
        $this->statementDescuento ??= $this->pdo->prepare('UPDATE stock SET cantidad = cantidad - ? WHERE id = ?');
        $this->statementStock->execute([$idStock]);
        $stock = $this->statementStock->fetch();

        if (! is_array($stock)) {
            $error = 'Stock no encontrado para el producto.';
        } elseif ($controlarStock && $consumo > (float) ($stock['cantidad'] ?? 0) + 0.0000001) {
            $error = 'Stock insuficiente para el producto ID '.$idProducto.'.';
        } elseif (! $this->statementDescuento->execute([$consumo, $idStock])) {
            $error = 'No se pudo descontar stock.';
        }

        return $error;
    }
}
