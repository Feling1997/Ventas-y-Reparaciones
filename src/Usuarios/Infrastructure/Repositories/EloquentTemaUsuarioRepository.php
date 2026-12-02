<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Infrastructure\Repositories;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;
use Ventas\Usuarios\Domain\Repositorios\TemaUsuarioRepository;

/**
 * Guarda el tema en usuarios.tema_oscuro (base sistema_core). El id de la sesión puede ser el del usuario
 * o el del usuario anterior (usuario_legacy_id), igual que en VerificarUsuarioSistema.
 */
final class EloquentTemaUsuarioRepository implements TemaUsuarioRepository
{
    public function esOscuro(int $usuarioId): bool
    {
        $oscuro = false;

        if ($usuarioId > 0) {
            try {
                $fila = $this->consulta($usuarioId)->first(['tema_oscuro']);
                $oscuro = (bool) ($fila->tema_oscuro ?? false);
            } catch (Throwable $error) {
                Log::warning('No se pudo leer el tema del usuario.', ['usuario' => $usuarioId, 'detalle' => $error->getMessage()]);
            }
        }

        return $oscuro;
    }

    public function guardar(int $usuarioId, bool $oscuro): bool
    {
        $ok = false;

        if ($usuarioId > 0) {
            try {
                $ok = $this->consulta($usuarioId)->update(['tema_oscuro' => $oscuro]) > 0
                    || $this->consulta($usuarioId)->exists();
            } catch (Throwable $error) {
                Log::error('No se pudo guardar el tema del usuario.', ['usuario' => $usuarioId, 'detalle' => $error->getMessage()]);
            }
        }

        return $ok;
    }

    /** Un solo usuario: primero el que tiene ese id; si no, el que lo tiene como id anterior. */
    private function consulta(int $usuarioId): Builder
    {
        $consulta = DB::connection('sistema_core')->table('usuarios')
            ->where(static fn (Builder $q): Builder => $q->where('id', $usuarioId)->orWhere('usuario_legacy_id', $usuarioId))
            ->orderByRaw('id = ? DESC', [$usuarioId])
            ->limit(1);

        return $consulta;
    }
}
