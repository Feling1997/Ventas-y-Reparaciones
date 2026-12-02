<?php

declare(strict_types=1);

namespace Ventas\Sistema\Domain\Repositorios;

/**
 * ARQ-004: datos de la instalación y de la base que muestra el diagnóstico.
 */
interface EntornoSistema
{
    /** @return array{nombre: string, version: string, modo: string} */
    public function datosSistema(): array;

    /**
     * Falla con una excepción si no se puede leer la tabla de migraciones.
     *
     * @return list<string>
     */
    public function migracionesEjecutadas(string $conexion): array;

    /**
     * Últimos 50 incidentes críticos de Reparaciones. Falla con una excepción si su tabla no existe.
     *
     * @return list<array{fecha: string, accion: mixed, mensaje: mixed, severidad: mixed}>
     */
    public function incidentesCriticos(): array;
}
