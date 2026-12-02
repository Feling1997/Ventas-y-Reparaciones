<?php

declare(strict_types=1);

namespace Ventas\Instalacion\Domain\Repositorios;

/**
 * ARQ-004: lo que la instalación guiada necesita del servidor (base de datos, carpetas, migraciones y configuración).
 */
interface EntornoInstalacion
{
    /** @return list<string> */
    public function sistemasInstalados(): array;

    /** @return array<string, array<int, string>> carpetas de migraciones por sistema */
    public function migracionesPorSistema(): array;

    public function modoReparaciones(): mixed;

    public function rutaAlmacenamiento(): string;

    public function almacenamientoEscribible(string $ruta): bool;

    public function baseConfigurada(): string;

    /** Falla con una excepción si no hay conexión con el servidor de base de datos. */
    public function verificarServidor(): void;

    public function baseExiste(string $base): bool;

    public function crearBase(string $base): void;

    public function migrar(string $conexion, string $carpeta): int;

    /** Guarda el modo de Reparaciones y devuelve la ruta del archivo. */
    public function guardarModoReparaciones(string $contenido): string;
}
