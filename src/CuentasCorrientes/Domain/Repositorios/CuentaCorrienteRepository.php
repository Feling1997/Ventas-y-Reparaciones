<?php

declare(strict_types=1);

namespace Ventas\CuentasCorrientes\Domain\Repositorios;

interface CuentaCorrienteRepository
{
    public function cuotasPendientesDetalle(string $buscar = '', string $estado = 'todos', string $orden = 'vencimiento', string $direccion = 'ASC'): array;

    public function resumenGeneral(): array;

    /** @param array<string, string> $filtros */
    public function listarRecibos(array $filtros = [], string $orden = 'fecha', string $direccion = 'DESC'): array;

    public function saldosFavorClientes(): array;

    public function buscarCuenta(int $id): ?array;

    public function cuotasPendientes(int $idCuenta): array;

    public function buscarRecibo(int $id): ?array;

    /** @return array{ok: bool, error: string} */
    public function anularRecibo(int $idRecibo, string $motivo, int $idUsuario): array;

    public function cantidadVencidasNoLeidas(int $idUsuario): int;

    public function cuentasVencidas(int $idUsuario): array;

    public function marcarAlertaLeida(int $idCuota, int $idUsuario): bool;

    public function marcarCuotaPagada(int $idCuota): bool;

    public function cancelarCuenta(int $idCuenta): bool;

    public function marcarAlertasLeidas(int $idUsuario): int;

    public function registrarAnticipo(int $idCliente, string $importe, string $observacion, int $idUsuario, string $formaPago = 'contado'): array;

    public function registrarPago(int $idCuenta, int $idCuota, string $importe, string $observacion, int $idUsuario, string $formaPago = 'EFECTIVO', ?string $tipoTarjeta = null, ?int $cuotasTarjeta = null): array;
}
