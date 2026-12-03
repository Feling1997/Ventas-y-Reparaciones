<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Domain\Repositorios;

interface ArchivoReparacionRepository
{
    /**
     * Datos de un archivo subido, o null si no es un archivo subido.
     *
     * @return array{nombre: string, mime: string|null, tamano: int|false, valido: bool}|null
     */
    public function describir(mixed $archivo): ?array;

    /**
     * Guarda el archivo subido en la carpeta y devuelve su ruta (false si falla).
     */
    public function guardar(string $carpeta, mixed $archivo): string|false;

    public function eliminar(string $ruta): void;

    public function existe(string $ruta): bool;

    public function contenido(string $ruta): string;

    public function mime(string $ruta): string;
}
