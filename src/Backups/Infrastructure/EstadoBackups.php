<?php

declare(strict_types=1);

namespace Ventas\Backups\Infrastructure;

use RuntimeException;
use Ventas\Backups\Domain\Repositorios\EstadoBackupsRepository;

final class EstadoBackups implements EstadoBackupsRepository
{
    public function directorio(): string
    {
        $ruta = (string) config('backups.estado_directorio', storage_path('app/private/herramientas-backups'));
        if (!is_dir($ruta) && !@mkdir($ruta, 0700, true) && !is_dir($ruta)) {
            throw new RuntimeException('No se puede escribir el estado del programador de backups.');
        }

        return $ruta;
    }

    public function leer(string $clave): array
    {
        $ruta = $this->directorio() . '/' . $this->clave($clave) . '.json';
        $datos = is_file($ruta) ? json_decode((string) file_get_contents($ruta), true) : [];

        return is_array($datos) ? $datos : [];
    }

    public function guardar(string $clave, array $datos): void
    {
        $ruta = $this->directorio() . '/' . $this->clave($clave) . '.json';
        $temporal = $ruta . '.' . bin2hex(random_bytes(6)) . '.tmp';
        if (file_put_contents($temporal, json_encode($datos, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), LOCK_EX) === false || !rename($temporal, $ruta)) {
            @unlink($temporal);
            throw new RuntimeException('No se pudo registrar el estado del backup.');
        }
    }

    public function exclusivo(callable $accion): mixed
    {
        $lock = fopen($this->directorio() . '/operacion.lock', 'c+b');
        if ($lock === false || !flock($lock, LOCK_EX | LOCK_NB)) {
            if (is_resource($lock)) {
                fclose($lock);
            }
            throw new RuntimeException('Ya hay una operación de backups en curso. Esperá a que termine.');
        }
        try {
            $resultado = $accion();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return $resultado;
    }

    private function clave(string $clave): string
    {
        if (!in_array($clave, ['automatico', 'manual', 'programador', 'externa'], true)) {
            throw new RuntimeException('Estado de backup no permitido.');
        }

        return $clave;
    }
}
