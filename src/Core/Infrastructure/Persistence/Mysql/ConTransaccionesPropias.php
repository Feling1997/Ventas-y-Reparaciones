<?php

declare(strict_types=1);

namespace Ventas\Core\Infrastructure\Persistence\Mysql;

/**
 * Transacciones que respetan una transacción ya abierta por quien llama (otro caso de uso
 * o las pruebas): solo confirma o revierte la que abrió el propio repositorio.
 * Requiere una propiedad `$pdo` de tipo PDO en la clase que lo usa.
 */
trait ConTransaccionesPropias
{
    /** @var list<bool> */
    private array $pilaTransaccionesPropias = [];

    private function iniciarTransaccion(): void
    {
        $propia = ! $this->pdo->inTransaction();

        if ($propia) {
            $this->pdo->beginTransaction();
        }

        $this->pilaTransaccionesPropias[] = $propia;
    }

    private function confirmarTransaccion(): void
    {
        $propia = (bool) array_pop($this->pilaTransaccionesPropias);

        if ($propia && $this->pdo->inTransaction()) {
            $this->pdo->commit();
        }
    }

    private function revertirTransaccion(): void
    {
        $propia = (bool) array_pop($this->pilaTransaccionesPropias);

        if ($propia && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
    }

    private function registrarError(string $origen, string $mensaje): void
    {
        error_log($origen . ': ' . $mensaje);
    }
}
