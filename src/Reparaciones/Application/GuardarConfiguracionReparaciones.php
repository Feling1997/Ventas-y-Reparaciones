<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Illuminate\Contracts\Filesystem\Factory as FilesystemFactory;
use Illuminate\Http\UploadedFile;
use Ventas\Reparaciones\Domain\Repositorios\ConfiguracionReparacionesRepository;

final class GuardarConfiguracionReparaciones
{
    public function __construct(
        private readonly ConfiguracionReparacionesRepository $configuracion,
        private readonly FilesystemFactory $filesystem
    ) {}

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function ejecutar(array $datos): array
    {
        $actual = $this->configuracion->obtenerTodo();
        $archivo = $datos['imagen_encabezado_archivo'] ?? null;
        $eliminarImagen = (string) ($datos['eliminar_imagen'] ?? '0') === '1';
        $modo = (string) ($datos['modo_encabezado'] ?? 'datos');
        $formato = (string) ($datos['formato_impresion'] ?? '');
        $errores = $this->errores($modo, $formato, $archivo);
        $configuracion = $actual;

        if ($errores === []) {
            $datos['imagen_encabezado'] = $this->gestionarImagen(
                $archivo,
                (string) ($actual['imagen_encabezado'] ?? ''),
                $eliminarImagen
            );
            unset($datos['imagen_encabezado_archivo'], $datos['eliminar_imagen']);
            $configuracion = $this->configuracion->guardar(array_merge($actual, $datos));
        }

        $resultado = [
            'ok' => $errores === [],
            'mensaje' => $errores === []
                ? 'Configuración de reparaciones guardada.'
                : 'Revise la configuración indicada.',
            'errors' => $errores,
            'configuracion' => $configuracion,
        ];

        return $resultado;
    }

    /**
     * @return array<string, string>
     */
    private function errores(string $modo, string $formato, mixed $archivo): array
    {
        $errores = [];

        if ($modo !== 'datos') {
            $errores['modo_encabezado'] = 'El modo de configuración no es válido.';
        }

        if (! in_array($formato, ['57', '58', '76', '80', '112', 'a6', 'a5', 'a4', 'carta', 'oficio'], true)) {
            $errores['formato_impresion'] = 'Seleccione un formato de impresión válido.';
        }

        if ($archivo !== null && ! $this->imagenPermitida($archivo)) {
            $errores['imagen_encabezado'] = 'Seleccione una imagen JPG, PNG o WEBP de hasta 5 MB.';
        }

        return $errores;
    }

    private function imagenPermitida(mixed $archivo): bool
    {
        $permitida = $archivo instanceof UploadedFile
            && $archivo->isValid()
            && $archivo->getSize() <= 5 * 1024 * 1024
            && in_array($archivo->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true);

        return $permitida;
    }

    private function gestionarImagen(mixed $archivo, string $imagenActual, bool $eliminarImagen): string
    {
        $ruta = $imagenActual;

        if ($archivo instanceof UploadedFile && $this->imagenPermitida($archivo)) {
            $nuevaRuta = $this->filesystem->disk('local')->putFile('reparaciones/configuracion', $archivo);

            if (is_string($nuevaRuta) && $nuevaRuta !== '') {
                $this->eliminarArchivo($imagenActual);
                $ruta = $nuevaRuta;
            }
        } elseif ($eliminarImagen) {
            $this->eliminarArchivo($imagenActual);
            $ruta = '';
        }

        return $ruta;
    }

    private function eliminarArchivo(string $ruta): void
    {
        if ($ruta !== '') {
            $this->filesystem->disk('local')->delete($ruta);
        }
    }
}
