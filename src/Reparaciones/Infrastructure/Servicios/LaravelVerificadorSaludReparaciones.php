<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Servicios;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;
use Ventas\Reparaciones\Domain\Servicios\VerificadorSaludReparaciones;

final class LaravelVerificadorSaludReparaciones implements VerificadorSaludReparaciones
{
    /**
     * @return array<string, string>
     */
    public function verificarBase(string $conexion): array
    {
        $estado = 'OK';
        $mensaje = 'conexion disponible';

        try {
            DB::connection($conexion)->getPdo();
        } catch (Throwable $exception) {
            $estado = 'ERROR';
            $mensaje = $exception->getMessage();
        }

        return ['estado' => $estado, 'mensaje' => $mensaje];
    }

    /**
     * @return array<string, string>
     */
    public function verificarStorage(): array
    {
        $estado = 'OK';
        $mensaje = 'storage disponible';

        try {
            Storage::disk('local')->exists('reparaciones');
        } catch (Throwable $exception) {
            $estado = 'ERROR';
            $mensaje = $exception->getMessage();
        }

        return ['estado' => $estado, 'mensaje' => $mensaje];
    }

    /**
     * @return array<string, string>
     */
    public function verificarCache(): array
    {
        $estado = 'OK';
        $mensaje = 'cache disponible';

        try {
            Cache::put('reparaciones.salud.cache', 'ok', 60);
            $mensaje = Cache::get('reparaciones.salud.cache') === 'ok' ? 'cache disponible' : 'cache sin lectura';
            $estado = $mensaje === 'cache disponible' ? 'OK' : 'WARNING';
        } catch (Throwable $exception) {
            $estado = 'ERROR';
            $mensaje = $exception->getMessage();
        }

        return ['estado' => $estado, 'mensaje' => $mensaje];
    }

    /**
     * @return array<string, string>
     */
    public function verificarConfiguracion(): array
    {
        $modo = (string) config('reparaciones.modo');
        $estado = $modo === 'laravel' ? 'OK' : 'WARNING';
        $mensaje = 'modo='.$modo;

        return ['estado' => $estado, 'mensaje' => $mensaje];
    }

    /**
     * @return array<string, string>
     */
    public function verificarMigraciones(): array
    {
        $estado = 'OK';
        $mensaje = 'migrate:status disponible';

        try {
            $codigo = Artisan::call('migrate:status', ['--database' => 'sistema_reparaciones']);
            $estado = $codigo === 0 ? 'OK' : 'WARNING';
        } catch (Throwable $exception) {
            $estado = 'WARNING';
            $mensaje = $exception->getMessage();
        }

        return ['estado' => $estado, 'mensaje' => $mensaje];
    }
}
