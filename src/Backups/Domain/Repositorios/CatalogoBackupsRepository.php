<?php

declare(strict_types=1);

namespace Ventas\Backups\Domain\Repositorios;

/**
 * ARQ-004: archivos de backup administrados por esta instalación (con su ficha firmada).
 */
interface CatalogoBackupsRepository
{
    public function registrar(string $directorio, array $datos): void;

    public function listar(string $directorio): array;

    public function obtener(string $directorio, string $nombre, bool $verificar = false): array;

    public function eliminar(string $directorio, string $nombre): void;

    public function retener(string $directorio, int $cantidad): void;
}
