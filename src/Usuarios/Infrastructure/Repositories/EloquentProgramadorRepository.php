<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Infrastructure\Repositories;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Ventas\Roles\Infrastructure\Models\RolModel;
use Ventas\Usuarios\Domain\Repositorios\ProgramadorRepository;
use Ventas\Usuarios\Infrastructure\Models\UsuarioCoreModel;

final class EloquentProgramadorRepository implements ProgramadorRepository
{
    private const ROL_TECNICO = 'Tecnico del sistema';

    public function designar(string $usuario): array
    {
        $resultado = ['ok' => false, 'error' => ''];

        try {
            $resultado = DB::connection('sistema_core')->transaction(fn (): array => $this->designarEnTransaccion($usuario));
        } catch (Throwable $error) {
            Log::error('No se pudo designar al programador.', ['usuario' => $usuario, 'detalle' => $error->getMessage()]);
            $resultado['error'] = 'No se pudo guardar. El detalle quedó en storage/logs/laravel.log.';
        }

        return $resultado;
    }

    /** @return array{ok: bool, error: string} */
    private function designarEnTransaccion(string $usuario): array
    {
        $rol = RolModel::query()->where('nombre', self::ROL_TECNICO)->where('activo', true)->first();
        $modelo = UsuarioCoreModel::query()->where('usuario', $usuario)->first();
        $resultado = ['ok' => false, 'error' => ''];

        if (!$rol instanceof RolModel) {
            $resultado['error'] = 'No existe el rol activo "Tecnico del sistema".';
        } elseif (!$modelo instanceof UsuarioCoreModel) {
            $resultado['error'] = 'No existe el usuario "' . $usuario . '". Revisá cómo lo escribís (es el nombre con el que ingresás).';
        } else {
            $modelo->activo = true;
            $modelo->save();
            $modelo->roles()->syncWithoutDetaching([(int) $rol->id]);
            $resultado['ok'] = true;
        }

        return $resultado;
    }
}
