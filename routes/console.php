<?php

use Ventas\Sistema\Application\CrearBackupSistema;
use Ventas\Sistema\Application\GenerarDiagnosticoSistema;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Ventas\Backups\Application\ProgramarBackupDiario;
use Ventas\Usuarios\Application\DesignarProgramador;
use Ventas\Usuarios\Application\InicializarRbacSistema;
use Ventas\Usuarios\Application\RestablecerAccesoAdministrador;
use Ventas\Usuarios\Infrastructure\Repositories\EloquentAccesoAdministradorRepository;
use Ventas\Usuarios\Infrastructure\Repositories\EloquentProgramadorRepository;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('sistema:diagnostico', function () {
    $diagnostico = app(GenerarDiagnosticoSistema::class)->ejecutar();

    $this->line('Estado general: ' . $diagnostico['estado_general']);
    $this->line('Version: ' . $diagnostico['version']);
    $this->line('Modo: ' . $diagnostico['modo']);
    $this->line(json_encode($diagnostico, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
})->purpose('Verifica PHP, MariaDB, storage, bases, migraciones y modo actual');

Artisan::command('sistema:backup', function () {
    $backup = app(CrearBackupSistema::class)->ejecutar();

    $this->line('Backup generado: ' . $backup['nombre']);
    $this->line(json_encode($backup, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
})->purpose('Genera respaldos de las bases del sistema');

Artisan::command('backups:programados', function () {
    $resultado = app(ProgramarBackupDiario::class)->ejecutar();
    $this->line('Backups: ' . $resultado['estado']);

    return $resultado['estado'] === 'ERROR' ? 1 : 0;
})->purpose('Comprueba el horario y ejecuta una vez al día el backup local configurado');

Artisan::command('usuarios:restablecer-acceso {usuario? : Nombre de usuario a crear o restablecer}', function () {
    app(InicializarRbacSistema::class)->ejecutar();
    $usuario = (string) ($this->argument('usuario') ?? $this->ask('Usuario administrador', 'admin'));
    $clave = (string) $this->secret('Contraseña nueva (mínimo ' . RestablecerAccesoAdministrador::LONGITUD_MINIMA_CLAVE . ' caracteres, no se muestra)');
    $confirmacion = (string) $this->secret('Repetí la contraseña');
    $restablecer = new RestablecerAccesoAdministrador(app(EloquentAccesoAdministradorRepository::class));
    $resultado = $restablecer->ejecutar($usuario, $clave, $confirmacion);

    if ($resultado['ok']) {
        $this->info($resultado['mensaje']);
        $this->line('Ya podés iniciar sesión con ese usuario y la contraseña que acabás de escribir.');
    } else {
        $this->error($resultado['mensaje']);
    }

    return $resultado['ok'] ? 0 : 1;
})->purpose('Crea o restablece un usuario Administrador pidiendo la contraseña sin mostrarla');

Artisan::command('usuarios:programador {usuario : Nombre de usuario con el que ingresás}', function () {
    app(InicializarRbacSistema::class)->ejecutar();
    $resultado = (new DesignarProgramador(new EloquentProgramadorRepository()))->ejecutar((string) $this->argument('usuario'));

    if ($resultado['ok']) {
        $this->info($resultado['mensaje']);
    } else {
        $this->error($resultado['mensaje']);
    }

    return $resultado['ok'] ? 0 : 1;
})->purpose('Marca a un usuario como programador: todos los permisos, siempre, y nadie se los puede quitar');

Schedule::command('backups:programados')->everyMinute()->withoutOverlapping(1440);
