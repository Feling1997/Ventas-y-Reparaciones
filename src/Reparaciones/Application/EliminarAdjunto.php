<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\AdjuntoRepository;
use Ventas\Reparaciones\Domain\Repositorios\ArchivoReparacionRepository;

final class EliminarAdjunto
{
    public function __construct(
        private readonly AdjuntoRepository $adjuntos,
        private readonly ArchivoReparacionRepository $archivos
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function ejecutar(int $id): array
    {
        $adjunto = $this->adjuntos->buscar($id);
        $ok = false;

        if ($adjunto !== null) {
            $this->archivos->eliminar($adjunto['ruta']);

            if ($adjunto['miniatura'] !== null && $adjunto['miniatura'] !== $adjunto['ruta']) {
                $this->archivos->eliminar($adjunto['miniatura']);
            }

            $ok = $this->adjuntos->eliminar($id);
        }

        $resultado = ['ok' => $ok, 'id' => $id];

        return $resultado;
    }
}
