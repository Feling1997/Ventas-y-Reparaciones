<?php

declare(strict_types=1);

namespace Ventas\Backups\Application;

use DateTimeZone;
use RuntimeException;
use Ventas\Backups\Domain\Repositorios\DirectorioBackups;
use Ventas\Backups\Domain\Repositorios\EntornoBackups;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;

final class ConfiguracionBackups
{
    public function __construct(private readonly ConfiguracionRepository $repositorio, private readonly DirectorioBackups $directorio, private readonly EntornoBackups $entorno)
    {
    }

    public function obtener(): array
    {
        $datos = $this->repositorio->obtenerGeneral();
        $ruta = (string) ($datos['backup_ruta_local'] ?? '');
        if ($ruta === '') {
            $ruta = $this->entorno->rutaPredeterminada();
        } elseif (!preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $ruta)) {
            $ruta = $this->entorno->rutaAbsoluta($ruta);
        }

        return [
            'ruta' => str_replace('\\', '/', $ruta),
            'automatico' => ($datos['backup_automatico'] ?? '0') === '1',
            'hora' => (string) ($datos['backup_hora'] ?? '22:00'),
            'zona' => (string) ($datos['backup_zona_horaria'] ?? $this->entorno->zonaHoraria()),
            'retencion' => max(1, (int) ($datos['backup_retencion'] ?? 30)),
        ];
    }

    public function guardar(array $datos): array
    {
        if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', (string) ($datos['hora'] ?? ''))
            || !in_array($datos['zona'] ?? '', DateTimeZone::listIdentifiers(), true)
            || filter_var($datos['retencion'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 3650]]) === false) {
            throw new RuntimeException('Revisá la hora, la zona horaria y la retención (1 a 3650 backups).');
        }
        $carpeta = $this->directorio->validar((string) ($datos['ruta'] ?? ''), true);
        $guardado = $this->repositorio->guardar([
            'backup_ruta_local' => $carpeta['ruta'], 'backup_automatico' => !empty($datos['automatico']) ? '1' : '0',
            'backup_hora' => $datos['hora'], 'backup_frecuencia' => 'diario',
            'backup_zona_horaria' => $datos['zona'], 'backup_retencion' => (string) $datos['retencion'],
        ]);
        if (!$guardado) {
            throw new RuntimeException('No se pudo persistir la configuración de backups.');
        }

        return $this->obtener();
    }

    public function externa(): array
    {
        $datos = $this->repositorio->obtenerGeneral();
        // Las claves antiguas se conservan; bucket debe ser el ID de B2, no el nombre visible.
        $datos['backup_b2_bucket_id'] = $datos['backup_b2_bucket_id'] ?? $datos['backup_b2_bucket'] ?? '';
        $datos['backup_b2_carpeta'] = $datos['backup_b2_carpeta'] ?? $datos['backup_b2_prefijo'] ?? 'sistema-ventas';

        return $datos;
    }
}
