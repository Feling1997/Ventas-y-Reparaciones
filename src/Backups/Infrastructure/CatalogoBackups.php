<?php

declare(strict_types=1);

namespace Ventas\Backups\Infrastructure;

use RuntimeException;
use Ventas\Backups\Domain\Repositorios\CatalogoBackupsRepository;

final class CatalogoBackups implements CatalogoBackupsRepository
{
    public function registrar(string $directorio, array $datos): void
    {
        $datos['firma'] = $this->firma($datos);
        $ruta = $directorio . '/' . $datos['nombre'] . '.json';
        if (file_put_contents($ruta, json_encode($datos, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
            throw new RuntimeException('No se pudo registrar el archivo de backup.');
        }
    }

    public function listar(string $directorio): array
    {
        $archivos = [];
        foreach (glob($directorio . '/erp_backup_*.tar.gz.json') ?: [] as $ruta) {
            $datos = $this->leer($directorio, basename($ruta, '.json'));
            if ($datos !== null) {
                $archivos[] = $datos;
            }
        }
        usort($archivos, static fn (array $a, array $b): int => strcmp($b['fecha'], $a['fecha']));

        return $archivos;
    }

    public function obtener(string $directorio, string $nombre, bool $verificar = false): array
    {
        $datos = $this->leer($directorio, $nombre);
        if ($datos === null || ($verificar && !hash_equals($datos['sha256'], (string) hash_file('sha256', $directorio . '/' . $nombre)))) {
            throw new RuntimeException('Backup no encontrado, no administrado por esta instalación o dañado.');
        }

        return $datos;
    }

    public function eliminar(string $directorio, string $nombre): void
    {
        $this->obtener($directorio, $nombre, true);
        if (!unlink($directorio . '/' . $nombre)) {
            throw new RuntimeException('No se pudo eliminar el backup.');
        }
        @unlink($directorio . '/' . $nombre . '.json');
    }

    public function retener(string $directorio, int $cantidad): void
    {
        foreach (array_slice($this->listar($directorio), max(1, $cantidad)) as $archivo) {
            $this->eliminar($directorio, $archivo['nombre']);
        }
    }

    private function leer(string $directorio, string $nombre): ?array
    {
        $datos = null;
        if (preg_match('/^erp_backup_\d{8}_\d{6}_[a-f0-9]{16}\.tar\.gz$/D', $nombre)) {
            $ruta = $directorio . '/' . $nombre;
            $meta = $ruta . '.json';
            if (is_file($ruta) && is_file($meta) && !is_link($ruta) && !is_link($meta)
                && realpath(dirname($ruta)) === realpath($directorio)) {
                $candidato = json_decode((string) file_get_contents($meta), true);
                if (is_array($candidato) && ($candidato['nombre'] ?? '') === $nombre
                    && is_string($candidato['firma'] ?? null) && hash_equals($this->firma($candidato), $candidato['firma'])
                    && ($candidato['tamano'] ?? 0) > 0 && filesize($ruta) === $candidato['tamano']) {
                    unset($candidato['firma']);
                    $datos = $candidato;
                }
            }
        }

        return $datos;
    }

    private function firma(array $datos): string
    {
        unset($datos['firma']);
        $clave = (string) config('app.key');
        if ($clave === '') {
            throw new RuntimeException('Falta la clave de instalación para identificar backups administrados.');
        }

        return hash_hmac('sha256', json_encode($datos, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $clave);
    }
}
