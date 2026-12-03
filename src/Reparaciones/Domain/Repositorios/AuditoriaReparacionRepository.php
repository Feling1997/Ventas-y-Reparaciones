<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Domain\Repositorios;

interface AuditoriaReparacionRepository
{
    /**
     * @param  array<string, mixed>  $campos
     */
    public function registrar(array $campos): int;

    /**
     * Acción, tiempo y resultado de cada evento, ordenados por acción.
     *
     * @return array<int, array{accion: string, tiempo_ms: int, resultado: string}>
     */
    public function eventos(): array;

    public function contarUltimas24Horas(): int;

    public function contarPorSeveridad(string $severidad, bool $soloFallidas): int;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function fallidasRecientes(int $limite): array;
}
