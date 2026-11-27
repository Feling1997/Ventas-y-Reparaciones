<?php

declare(strict_types=1);

namespace Ventas\Core\Usuarios\Infrastructure\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;
use Ventas\Core\Roles\Infrastructure\Models\RolModel;
use Ventas\Core\Usuarios\Domain\Repositorios\AccesoAdministradorRepository;
use Ventas\Core\Usuarios\Infrastructure\Models\UsuarioCoreModel;

final class EloquentAccesoAdministradorRepository implements AccesoAdministradorRepository
{
    private const ROL_ADMINISTRADOR = 'Administrador';

    public function restablecer(string $usuario, string $clave): array
    {
        $resultado = ['ok' => false, 'creado' => false, 'error' => ''];

        try {
            $resultado = DB::connection('sistema_core')->transaction(
                fn (): array => $this->restablecerEnTransaccion($usuario, $clave)
            );
        } catch (Throwable $error) {
            Log::error('No se pudo restablecer el acceso administrador.', [
                'usuario' => $usuario,
                'excepcion' => $error::class,
                'detalle' => $error->getMessage(),
            ]);
            $resultado['error'] = 'No se pudo guardar el usuario. El detalle quedó en storage/logs/laravel.log.';
        }

        return $resultado;
    }

    /**
     * @return array{ok: bool, creado: bool, error: string}
     */
    private function restablecerEnTransaccion(string $usuario, string $clave): array
    {
        $resultado = ['ok' => false, 'creado' => false, 'error' => ''];
        $rol = RolModel::query()
            ->where('nombre', self::ROL_ADMINISTRADOR)
            ->where('activo', true)
            ->first();

        if (!$rol instanceof RolModel) {
            $resultado['error'] = 'No existe el rol activo "Administrador". Iniciá el sistema una vez o revisá la tabla roles.';
        } else {
            $modelo = UsuarioCoreModel::query()->where('usuario', $usuario)->first();
            $creado = !$modelo instanceof UsuarioCoreModel;

            if ($creado) {
                $modelo = new UsuarioCoreModel();
                $modelo->nombre = $usuario;
                $modelo->usuario = $usuario;
            }

            $modelo->clave = Hash::make($clave);
            $modelo->activo = true;
            $modelo->rol = 'ADMIN';
            $modelo->permisos = null;
            $modelo->save();
            $modelo->roles()->sync([(int) $rol->id]);
            $resultado = ['ok' => true, 'creado' => $creado, 'error' => ''];
        }

        return $resultado;
    }
}
