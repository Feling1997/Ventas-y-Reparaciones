<?php

declare(strict_types=1);

namespace Ventas\Backups\Application;

use Carbon\CarbonImmutable;
use Throwable;
use Ventas\Backups\Domain\Repositorios\EstadoBackupsRepository;

final class ProgramarBackupDiario
{
    public function __construct(private readonly ConfiguracionBackups $configuracion, private readonly GestionarBackups $backups, private readonly EstadoBackupsRepository $estado)
    {
    }

    public function ejecutar(): array
    {
        $config = $this->configuracion->obtener();
        $ahora = CarbonImmutable::now($config['zona']);
        $this->estado->guardar('programador', ['fecha' => $ahora->toIso8601String()]);
        $ultima = $this->estado->leer('automatico');
        $hoy = $ahora->format('Y-m-d');
        $yaIntentado = isset($ultima['fecha']) && CarbonImmutable::parse($ultima['fecha'])->setTimezone($config['zona'])->format('Y-m-d') === $hoy;
        $resultado = ['estado' => 'sin_cambios'];
        if ($config['automatico'] && $ahora->format('H:i') >= $config['hora'] && !$yaIntentado) {
            try {
                $resultado = ['estado' => 'OK', 'archivo' => $this->backups->crear('automatico')['nombre']];
            } catch (Throwable) {
                $resultado = ['estado' => 'ERROR', 'mensaje' => 'Falló el backup automático. Consultá su estado en Backups.'];
            }
        }

        return $resultado;
    }
}
