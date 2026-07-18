<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Ventas\Reparaciones\Domain\Repositorios\ConfiguracionReparacionesRepository;

final class ObtenerImagenConfiguracionReparaciones
{
    public function __construct(
        private readonly ConfiguracionReparacionesRepository $configuracion,
        private readonly FilesystemFactory $filesystem
    ) {}

    /**
     * @return array{encontrada: bool, contenido: string, mime: string}
     */
    public function ejecutar(): array
    {
        $ruta = (string) ($this->configuracion->obtenerTodo()['imagen_encabezado'] ?? '');
        $disco = $this->filesystem->disk('local');
        $encontrada = $ruta !== '' && $disco->exists($ruta);
        $resultado = [
            'encontrada' => $encontrada,
            'contenido' => $encontrada ? (string) $disco->get($ruta) : '',
            'mime' => $encontrada ? (string) $disco->mimeType($ruta) : 'application/octet-stream',
        ];

        return $resultado;
    }
}
