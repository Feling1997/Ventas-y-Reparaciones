<?php

declare(strict_types=1);

namespace Ventas\Instalacion\Application;

use Throwable;
use Ventas\Instalacion\Domain\Repositorios\EntornoInstalacion;

/**
 * Instalación guiada. ARQ-010 (DEC-2026-11-30-02): una sola base (DB_DATABASE) para los dos sistemas;
 * se migran solo las tablas de los sistemas instalados (SISTEMAS_INSTALADOS, config/sistemas.php).
 */
final class VerificarInstalacion
{
    public function __construct(private readonly EntornoInstalacion $entorno)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function ejecutar(bool $preparar = false): array
    {
        $resultado = [
            'php' => $this->php(),
            'extensiones' => $this->extensiones(),
            'mariadb' => $this->mariadb(),
            'storage' => $this->storage(),
            'bases' => $preparar ? $this->crearBases() : $this->bases(),
            'migraciones' => $preparar ? $this->migrar() : ['estado' => 'PENDIENTE', 'mensaje' => 'No ejecutado'],
            'sistemas' => ['estado' => 'OK', 'mensaje' => implode(' y ', $this->entorno->sistemasInstalados())],
            'modo' => $this->entorno->modoReparaciones(),
        ];

        return $resultado;
    }

    /**
     * @return array<string, mixed>
     */
    private function php(): array
    {
        $datos = [
            'estado' => version_compare(PHP_VERSION, '8.2.0', '>=') ? 'OK' : 'WARNING',
            'version' => PHP_VERSION,
        ];

        return $datos;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function extensiones(): array
    {
        $requeridas = ['pdo_mysql', 'mbstring', 'gd', 'fileinfo'];
        $datos = [];

        foreach ($requeridas as $extension) {
            $datos[$extension] = [
                'estado' => extension_loaded($extension) ? 'OK' : 'ERROR',
            ];
        }

        return $datos;
    }

    /**
     * @return array<string, string>
     */
    private function mariadb(): array
    {
        $estado = 'OK';
        $mensaje = 'conexion disponible';

        try {
            $this->entorno->verificarServidor();
        } catch (Throwable $throwable) {
            $estado = 'ERROR';
            $mensaje = $throwable->getMessage();
        }

        return ['estado' => $estado, 'mensaje' => $mensaje];
    }

    /**
     * @return array<string, string>
     */
    private function storage(): array
    {
        $ruta = $this->entorno->rutaAlmacenamiento();
        $estado = $this->entorno->almacenamientoEscribible($ruta) ? 'OK' : 'ERROR';

        return ['estado' => $estado, 'ruta' => $ruta];
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function bases(): array
    {
        $base = $this->baseUnica();
        $datos = [$base => ['estado' => $this->entorno->baseExiste($base) ? 'OK' : 'PENDIENTE']];

        return $datos;
    }

    private function baseUnica(): string
    {
        $base = $this->entorno->baseConfigurada();

        return $base;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private function crearBases(): array
    {
        $base = $this->baseUnica();
        $existia = $this->entorno->baseExiste($base);
        $this->entorno->crearBase($base);
        $datos = [$base => ['estado' => 'OK', 'mensaje' => $existia ? 'base ya existia' : 'base creada']];

        return $datos;
    }

    /**
     * @return array<string, mixed>
     */
    private function migrar(): array
    {
        $datos = ['estado' => 'OK'];

        foreach ($this->entorno->migracionesPorSistema() as $sistema => $paths) {
            $datos[$sistema] = in_array($sistema, $this->entorno->sistemasInstalados(), true)
                ? $this->migrarPaths('mysql', (array) $paths)
                : ['estado' => 'OK', 'mensaje' => 'no instalado'];
        }

        return $datos;
    }

    /**
     * @param array<int, string> $paths
     * @return array<int, array<string, mixed>>
     */
    private function migrarPaths(string $database, array $paths): array
    {
        $datos = [];

        foreach ($paths as $path) {
            $codigo = $this->entorno->migrar($database, $path);
            $datos[] = ['path' => $path, 'codigo' => $codigo];
        }

        return $datos;
    }

}
