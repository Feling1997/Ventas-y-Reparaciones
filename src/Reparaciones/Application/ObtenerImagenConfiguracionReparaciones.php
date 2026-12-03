<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\ArchivoReparacionRepository;
use Ventas\Reparaciones\Domain\Repositorios\ConfiguracionReparacionesRepository;

final class ObtenerImagenConfiguracionReparaciones
{
    public function __construct(
        private readonly ConfiguracionReparacionesRepository $configuracion,
        private readonly ArchivoReparacionRepository $archivos
    ) {}

    /**
     * @return array{encontrada: bool, contenido: string, mime: string}
     */
    public function ejecutar(): array
    {
        $ruta = (string) ($this->configuracion->obtenerTodo()['imagen_encabezado'] ?? '');
        $encontrada = $ruta !== '' && $this->archivos->existe($ruta);
        $resultado = [
            'encontrada' => $encontrada,
            'contenido' => $encontrada ? $this->archivos->contenido($ruta) : '',
            'mime' => $encontrada ? $this->archivos->mime($ruta) : 'application/octet-stream',
        ];

        return $resultado;
    }
}
