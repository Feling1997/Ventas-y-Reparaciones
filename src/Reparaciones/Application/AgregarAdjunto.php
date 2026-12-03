<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\AdjuntoRepository;
use Ventas\Reparaciones\Domain\Repositorios\ArchivoReparacionRepository;

final class AgregarAdjunto
{
    public function __construct(
        private readonly AdjuntoRepository $adjuntos,
        private readonly ArchivoReparacionRepository $archivos
    ) {}

    /**
     * @param array<string, mixed> $datos
     * @return array<string, mixed>
     */
    public function ejecutar(array $datos): array
    {
        $archivo = $datos['archivo'] ?? null;
        $descripcion = $this->archivos->describir($archivo);
        $reparacionId = (int) ($datos['reparacion_id'] ?? 0);
        $ok = false;
        $adjuntoId = null;
        $mensaje = 'Archivo invalido.';

        if ($descripcion !== null && $this->archivoPermitido($descripcion)) {
            $ruta = $this->archivos->guardar('reparaciones/adjuntos/' . $reparacionId, $archivo);
            $miniatura = $this->miniatura($descripcion, $ruta);
            $adjuntoId = $this->adjuntos->crear([
                'reparacion_id' => $reparacionId,
                'nombre' => $descripcion['nombre'],
                'ruta' => $ruta,
                'miniatura' => $miniatura,
                'mime' => $descripcion['mime'],
                'tamano' => $descripcion['tamano'],
            ]);
            $ok = true;
            $mensaje = 'Adjunto guardado.';
        }

        $resultado = ['ok' => $ok, 'id' => $adjuntoId, 'mensaje' => $mensaje];

        return $resultado;
    }

    /**
     * @param array{nombre: string, mime: string|null, tamano: int|false, valido: bool} $archivo
     */
    private function archivoPermitido(array $archivo): bool
    {
        $permitido = $archivo['tamano'] <= 10 * 1024 * 1024
            && in_array($archivo['mime'], ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true);

        return $permitido;
    }

    /**
     * @param array{nombre: string, mime: string|null, tamano: int|false, valido: bool} $archivo
     */
    private function miniatura(array $archivo, string $ruta): ?string
    {
        $miniatura = null;
        $mime = (string) $archivo['mime'];

        if (str_starts_with($mime, 'image/')) {
            $miniatura = $ruta;
        }

        return $miniatura;
    }
}
