<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Repositories;

use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Http\UploadedFile;
use Ventas\Reparaciones\Domain\Repositorios\ArchivoReparacionRepository;

/**
 * Archivos de Reparaciones en el disco «local» de Laravel.
 */
final class LaravelArchivoReparacionRepository implements ArchivoReparacionRepository
{
    public function __construct(private readonly FilesystemFactory $filesystem) {}

    /**
     * @return array{nombre: string, mime: string|null, tamano: int|false, valido: bool}|null
     */
    public function describir(mixed $archivo): ?array
    {
        $datos = null;

        if ($archivo instanceof UploadedFile) {
            $datos = [
                'nombre' => $archivo->getClientOriginalName(),
                'mime' => $archivo->getMimeType(),
                'tamano' => $archivo->getSize(),
                'valido' => $archivo->isValid(),
            ];
        }

        return $datos;
    }

    public function guardar(string $carpeta, mixed $archivo): string|false
    {
        $ruta = $this->filesystem->disk('local')->putFile($carpeta, $archivo);

        return $ruta;
    }

    public function eliminar(string $ruta): void
    {
        $this->filesystem->disk('local')->delete($ruta);
    }

    public function existe(string $ruta): bool
    {
        $existe = $this->filesystem->disk('local')->exists($ruta);

        return $existe;
    }

    public function contenido(string $ruta): string
    {
        $contenido = (string) $this->filesystem->disk('local')->get($ruta);

        return $contenido;
    }

    public function mime(string $ruta): string
    {
        $mime = (string) $this->filesystem->disk('local')->mimeType($ruta);

        return $mime;
    }
}
