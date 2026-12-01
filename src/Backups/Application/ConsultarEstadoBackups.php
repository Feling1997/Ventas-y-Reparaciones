<?php

declare(strict_types=1);

namespace Ventas\Backups\Application;

use Carbon\CarbonImmutable;
use RuntimeException;
use Throwable;
use Ventas\Backups\Domain\Repositorios\BackblazeStorageRepository;
use Ventas\Backups\Infrastructure\CatalogoBackups;
use Ventas\Backups\Infrastructure\DirectorioBackup;
use Ventas\Backups\Infrastructure\EstadoBackups;
use Ventas\Backups\Infrastructure\MysqlExportadorBasesBackup;

final class ConsultarEstadoBackups
{
    public function __construct(private readonly ConfiguracionBackups $configuracion, private readonly DirectorioBackup $directorio,
        private readonly CatalogoBackups $catalogo, private readonly EstadoBackups $historial, private readonly BackblazeStorageRepository $externa)
    {
    }

    public function ejecutar(): array
    {
        $config = $this->configuracion->obtener();
        $datos = ['configuracion' => $config, 'estado' => 'OK', 'problemas' => [], 'archivos' => [], 'espacio' => null,
            'backblaze' => $this->externa->configurado($this->configuracion->externa()), 'proximo' => null,
            'mapeo' => (new MysqlExportadorBasesBackup())->mapa()];
        try {
            $carpeta = $this->directorio->validar($config['ruta']);
            $datos['espacio'] = $carpeta['espacio'];
            $datos['archivos'] = $this->catalogo->listar($carpeta['ruta']);
            if ($carpeta['espacio'] !== null && $carpeta['espacio'] < 1073741824) {
                $datos['problemas'][] = ['estado' => 'WARNING', 'mensaje' => 'Queda menos de 1 GB en la unidad de backups.'];
            }
        } catch (Throwable $error) {
            $datos['problemas'][] = ['estado' => 'ERROR', 'mensaje' => get_class($error) === RuntimeException::class ? $error->getMessage() : 'No se pudo comprobar el directorio de backups.'];
        }
        if ($datos['archivos'] === []) {
            $datos['problemas'][] = ['estado' => 'WARNING', 'mensaje' => 'Todavía no hay backups en la carpeta.'];
        }
        $datos['automatico'] = $this->historial->leer('automatico');
        $datos['programador'] = $this->historial->leer('programador');
        $datos['manual'] = $this->historial->leer('manual');
        $ahora = CarbonImmutable::now($config['zona']);
        if ($config['automatico']) {
            $prevista = $ahora->setTimeFromTimeString($config['hora']);
            $datos['proximo'] = ($prevista->isAfter($ahora) ? $prevista : $prevista->addDay())->toIso8601String();
            $pulso = $datos['programador']['fecha'] ?? null;
            $esperada = $prevista->isAfter($ahora) ? $prevista->subDay() : $prevista;
            $ultima = $datos['automatico'];
            if (($ultima['estado'] ?? '') === 'ERROR') {
                $datos['problemas'][] = ['estado' => 'ERROR', 'mensaje' => 'El último backup automático falló. ' . ($ultima['mensaje'] ?? '')];
            } elseif ($pulso === null || CarbonImmutable::parse($pulso)->lt($ahora->subMinutes(5))) {
                $datos['problemas'][] = ['estado' => 'WARNING', 'mensaje' => 'El backup automático no está funcionando. Revisá la tarea del sistema en el Programador de tareas de Windows.'];
            } elseif (($ultima['estado'] ?? '') !== 'OK' || !isset($ultima['fecha']) || CarbonImmutable::parse($ultima['fecha'])->lt($esperada)) {
                $datos['problemas'][] = ['estado' => 'WARNING', 'mensaje' => 'Falta el último backup automático.'];
            }
        }
        foreach ($datos['problemas'] as $problema) {
            if ($problema['estado'] === 'ERROR' || $datos['estado'] === 'OK') {
                $datos['estado'] = $problema['estado'];
            }
        }

        return $datos;
    }
}
