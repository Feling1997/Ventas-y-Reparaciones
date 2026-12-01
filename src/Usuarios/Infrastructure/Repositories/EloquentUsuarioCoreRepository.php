<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Infrastructure\Repositories;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Permisos\Infrastructure\Models\PermisoModel;
use Ventas\Roles\Infrastructure\Models\RolModel;
use Ventas\Usuarios\Domain\Entidades\CredencialesUsuario;
use Ventas\Usuarios\Domain\Entidades\PermisosUsuario;
use Ventas\Usuarios\Domain\Entidades\UsuarioCore;
use Ventas\Usuarios\Domain\Repositorios\UsuarioRepository;
use Ventas\Usuarios\Infrastructure\Models\UsuarioCoreModel;

final class EloquentUsuarioCoreRepository implements UsuarioRepository
{
    private const ROL_TECNICO = 'Tecnico del sistema';

    private const ROLES_ADMINISTRADORES = ['Dueno', 'Administrador', self::ROL_TECNICO];

    public function __construct(
        private readonly PermisoRepository $permisoRepository,
        private readonly EstadoFuncionalidades $estadoFuncionalidades
    ) {
    }

    public function listar(): array
    {
        $usuarios = [];
        $modelos = UsuarioCoreModel::query()->with('roles')->orderBy('usuario')->get();

        foreach ($modelos as $modelo) {
            $usuarios[] = $this->mapear($modelo);
        }

        return $usuarios;
    }

    public function listarParaActor(int $actorId): array
    {
        $usuarios = [];
        $actor = $this->resolverActor($actorId);
        $consulta = UsuarioCoreModel::query()->with('roles')->orderBy('usuario');

        if ($actor instanceof UsuarioCoreModel && !$this->esTecnico($actor)) {
            $administraUsuarios = $this->esAdministrador($actor)
                || $this->permisoRepository->usuarioTienePermiso((int) $actor->id, 'usuarios.ver');

            if ($administraUsuarios) {
                $consulta->where(static function ($query) use ($actor): void {
                    $query
                        ->where('id', (int) $actor->id)
                        ->orWhere('creado_por_usuario_id', (int) $actor->id);
                })->whereDoesntHave('roles', static function ($query): void {
                    $query->where('nombre', self::ROL_TECNICO);
                });
            } else {
                $consulta->where('id', (int) $actor->id);
            }
        } elseif (!$actor instanceof UsuarioCoreModel) {
            $consulta->whereRaw('1 = 0');
        }

        foreach ($consulta->get() as $modelo) {
            $usuarios[] = $this->mapear($modelo);
        }

        return $usuarios;
    }

    public function buscarPorId(int $id): ?UsuarioCore
    {
        $usuario = null;
        $modelo = UsuarioCoreModel::query()->with('roles')->where('id', $id)->first();

        if ($modelo instanceof UsuarioCoreModel) {
            $usuario = $this->mapear($modelo);
        }

        return $usuario;
    }

    public function buscarPorLegacyId(int $legacyId): ?UsuarioCore
    {
        $usuario = null;
        $modelo = UsuarioCoreModel::query()->with('roles')->where('usuario_legacy_id', $legacyId)->first();

        if ($modelo instanceof UsuarioCoreModel) {
            $usuario = $this->mapear($modelo);
        }

        return $usuario;
    }

    public function autenticarSistema(string $usuario, string $clave): ?UsuarioCore
    {
        $usuarioAutenticado = null;
        $modelo = UsuarioCoreModel::query()
            ->with('roles')
            ->where('usuario', trim($usuario))
            ->where('activo', true)
            ->whereHas('roles', static function ($consulta): void {
                $consulta->where('nombre', self::ROL_TECNICO)->where('roles.activo', true);
            })
            ->first();
        $credencialesValidas = $modelo instanceof UsuarioCoreModel
            && (string) $modelo->usuario === 'sistema'
            && $modelo->clave !== null
            && Hash::check($clave, (string) $modelo->clave);

        if ($credencialesValidas) {
            $usuarioAutenticado = $this->mapear($modelo);
        }

        return $usuarioAutenticado;
    }

    public function guardar(array $datos, int $actorId): UsuarioCore
    {
        $usuario = DB::connection('sistema_core')->transaction(
            fn (): UsuarioCore => $this->guardarEnTransaccion($datos, $actorId)
        );

        return $usuario;
    }

    private function guardarEnTransaccion(array $datos, int $actorId): UsuarioCore
    {
        $id = (int) ($datos['id'] ?? 0);
        $modelo = $id > 0 ? UsuarioCoreModel::query()->where('id', $id)->first() : null;
        $rolId = (int) ($datos['rol_id'] ?? 0);
        $rolNombre = trim((string) ($datos['rol_nombre'] ?? ''));
        $rol = $rolId > 0
            ? RolModel::query()->where('id', $rolId)->where('activo', true)->first()
            : RolModel::query()->whereRaw('LOWER(nombre) = ?', [mb_strtolower($rolNombre)])->where('activo', true)->first();
        $usuario = trim((string) ($datos['usuario'] ?? ''));
        $clave = trim((string) ($datos['clave'] ?? ''));
        $confirmacion = trim((string) ($datos['clave_confirmation'] ?? $clave));
        $actor = $this->resolverActor($actorId);

        if (!$actor instanceof UsuarioCoreModel || !$this->actorPuedeAdministrar($actorId)) {
            throw new RuntimeException('No posee permisos para administrar usuarios.');
        }

        $this->validarPermisosDelegados($actor, (array) ($datos['permisos'] ?? []));

        if ($modelo instanceof UsuarioCoreModel && !$this->actorPuedeGestionar($actor, $modelo)) {
            throw new RuntimeException('No puede modificar un usuario fuera de su jerarquia.');
        }

        if ($usuario === '' || (!$rol instanceof RolModel && $rolNombre === '')) {
            throw new RuntimeException('Usuario y tipo son obligatorios.');
        }

        if (!$modelo instanceof UsuarioCoreModel && $clave === '') {
            throw new RuntimeException('La contrasena es obligatoria para un usuario nuevo.');
        }

        if ($clave !== $confirmacion) {
            throw new RuntimeException('La confirmacion de contrasena no coincide.');
        }

        if ($modelo instanceof UsuarioCoreModel && $this->esTecnico($modelo)) {
            throw new RuntimeException('El usuario Sistema no puede modificarse desde la administración de usuarios.');
        }

        if (
            !$rol instanceof RolModel
            && !$this->actorPuedeAsignarNombreRol($actor, $rolNombre)
        ) {
            throw new RuntimeException('No puede crear un rol con una jerarquia superior.');
        }

        if (!$rol instanceof RolModel) {
            $rol = new RolModel([
                'nombre' => $rolNombre,
                'descripcion' => 'Rol reutilizable creado desde Usuarios.',
                'activo' => true,
            ]);
            $rol->save();
        }

        if (!$this->actorPuedeAsignarRol($actor, $rol)) {
            throw new RuntimeException('No puede crear un usuario con una jerarquia superior.');
        }

        if (!$modelo instanceof UsuarioCoreModel) {
            $modelo = new UsuarioCoreModel();
            $modelo->creado_por_usuario_id = (int) $actor->id;
        }

        $nombreCompleto = trim(trim((string) ($datos['nombre'] ?? '')) . ' ' . trim((string) ($datos['apellido'] ?? '')));
        $valores = [
            'usuario_legacy_id' => $datos['usuario_legacy_id'] ?? null,
            'nombre' => $nombreCompleto,
            'usuario' => $usuario,
            'email' => trim((string) ($datos['email'] ?? '')),
            'activo' => (bool) ($datos['activo'] ?? true),
            'permisos' => $this->normalizarPermisos($datos['permisos'] ?? []),
            'rol' => $rol instanceof RolModel
                && in_array((string) $rol->nombre, ['Dueno', 'Administrador', self::ROL_TECNICO], true)
                ? 'ADMIN'
                : 'VENDEDOR',
        ];

        if ($clave !== '' && $clave === $confirmacion) {
            $valores['clave'] = Hash::make($clave);
        }

        $modelo->fill($valores);
        $modelo->save();

        if ($rol instanceof RolModel) {
            $this->asignarRol((int) $modelo->id, (int) $rol->id);
            $this->guardarPlantillaRol(
                $rol,
                (array) ($datos['permisos'] ?? []),
                (bool) ($datos['actualizar_permisos_rol'] ?? false),
                $rolId === 0
            );
        }

        return $this->mapear($modelo->fresh('roles'));
    }

    public function cambiarEstado(int $id, bool $activo, int $actorId): bool
    {
        $actualizado = false;
        $modelo = UsuarioCoreModel::query()->where('id', $id)->first();
        $actor = $this->resolverActor($actorId);

        if (
            $modelo instanceof UsuarioCoreModel
            && $actor instanceof UsuarioCoreModel
            && $this->actorPuedeGestionar($actor, $modelo)
            && (string) $modelo->usuario !== 'sistema'
            && !$this->esTecnico($modelo)
        ) {
            $critico = $modelo->roles()->whereIn('nombre', ['Dueno', 'Administrador'])->exists();
            $otrosActivos = $critico && !$this->esTecnico($actor)
                ? $this->cantidadAdministradoresActivos((int) $modelo->id)
                : 1;

            if ($activo || !$critico || $otrosActivos > 0) {
                $modelo->activo = $activo;
                $actualizado = (bool) $modelo->save();
            }
        }

        return $actualizado;
    }

    public function eliminar(int $id, int $actorId): bool
    {
        $eliminado = false;
        $modelo = UsuarioCoreModel::query()->where('id', $id)->first();
        $actor = $this->resolverActor($actorId);

        if (
            $modelo instanceof UsuarioCoreModel
            && $actor instanceof UsuarioCoreModel
            && $id !== $actorId
            && $this->actorPuedeGestionar($actor, $modelo)
            && (string) $modelo->usuario !== 'sistema'
            && !$this->esTecnico($modelo)
        ) {
            $critico = $modelo->roles()->whereIn('nombre', ['Dueno', 'Administrador'])->exists();
            $otrosActivos = $critico && !$this->esTecnico($actor)
                ? $this->cantidadAdministradoresActivos((int) $modelo->id)
                : 1;

            if (!$critico || $otrosActivos > 0) {
                try {
                    $eliminado = (bool) $modelo->delete();
                } catch (\Throwable) {
                    $eliminado = false;
                }
            }
        }

        return $eliminado;
    }

    public function cambiarClave(
        int $id,
        string $claveActual,
        string $clave,
        string $confirmacion,
        int $actorId
    ): bool {
        $actualizada = false;
        $modelo = UsuarioCoreModel::query()
            ->where(static function ($query) use ($id): void {
                $query->where('id', $id)->orWhere('usuario_legacy_id', $id);
            })
            ->first();
        $actor = $this->resolverActor($actorId);
        $esPropia = $actor instanceof UsuarioCoreModel
            && $modelo instanceof UsuarioCoreModel
            && (int) $actor->id === (int) $modelo->id;
        $claveValida = $modelo instanceof UsuarioCoreModel
            && $modelo->clave !== null
            && Hash::check($claveActual, (string) $modelo->clave);

        if (
            $modelo instanceof UsuarioCoreModel
            && $esPropia
            && $claveValida
            && $clave !== ''
            && $clave === $confirmacion
        ) {
            $modelo->clave = Hash::make($clave);
            $actualizada = (bool) $modelo->save();
        }

        return $actualizada;
    }

    private function cantidadAdministradoresActivos(int $exceptoUsuarioId): int
    {
        $cantidad = UsuarioCoreModel::query()
            ->where('id', '<>', $exceptoUsuarioId)
            ->where('activo', true)
            ->whereHas('roles', static function ($query): void {
                $query->whereIn('nombre', ['Dueno', 'Administrador'])->where('roles.activo', true);
            })
            ->count();

        return $cantidad;
    }

    public function asignarRol(int $usuarioId, int $rolId): bool
    {
        $asignado = false;
        $usuario = UsuarioCoreModel::query()->where('id', $usuarioId)->first();
        $rol = RolModel::query()->where('id', $rolId)->first();

        if ($usuario instanceof UsuarioCoreModel && $rol instanceof RolModel) {
            $usuario->roles()->sync([$rolId]);
            $asignado = true;
        }

        return $asignado;
    }

    public function sincronizarLegacy(array $usuarioSesion, int $rolId): UsuarioCore
    {
        $legacyId = (int) ($usuarioSesion['id'] ?? 0);
        $nombreUsuario = (string) ($usuarioSesion['usuario'] ?? '');
        $usuario = UsuarioCoreModel::query()
            ->where(static function ($query) use ($legacyId, $nombreUsuario): void {
                $query
                    ->where('usuario_legacy_id', $legacyId)
                    ->orWhere('id', $legacyId)
                    ->orWhere('usuario', $nombreUsuario);
            })
            ->first();
        $esNuevo = !$usuario instanceof UsuarioCoreModel;

        if ($esNuevo) {
            $usuario = new UsuarioCoreModel();
        }

        $valores = [
            'usuario_legacy_id' => $legacyId > 0 ? $legacyId : null,
            'usuario' => $nombreUsuario,
            'activo' => true,
            'ultimo_acceso' => now(),
        ];

        if ($esNuevo || trim((string) $usuario->nombre) === '') {
            $valores['nombre'] = $nombreUsuario;
        }

        $usuario->fill($valores);
        $usuario->save();

        if (!$usuario->roles()->exists()) {
            $this->asignarRol((int) $usuario->id, $rolId);
        }

        return $this->mapear($usuario->fresh('roles'));
    }

    public function asegurarUsuarioTecnico(): void
    {
        $rol = RolModel::query()->where('nombre', self::ROL_TECNICO)->first();
        $tecnico = UsuarioCoreModel::query()
            ->where(static function ($query): void {
                $query->where('usuario', 'sistema')->orWhereHas('roles', static function ($roles): void {
                    $roles->where('nombre', self::ROL_TECNICO);
                });
            })
            ->orderByRaw("CASE WHEN usuario = 'sistema' THEN 0 ELSE 1 END")
            ->first();

        if ($rol instanceof RolModel && $tecnico instanceof UsuarioCoreModel) {
            $tecnico->activo = true;
            $tecnico->rol = 'ADMIN';
            $tecnico->permisos = [];
            $tecnico->save();
            $tecnico->roles()->sync([(int) $rol->id]);
        }
    }

    private function mapear(UsuarioCoreModel $modelo): UsuarioCore
    {
        $roles = [];

        foreach ($modelo->roles as $rol) {
            $roles[] = [
                'id' => (int) $rol->id,
                'nombre' => (string) $rol->nombre,
                'descripcion' => $rol->descripcion !== null ? (string) $rol->descripcion : null,
                'activo' => (bool) $rol->activo,
            ];
        }

        return new UsuarioCore(
            (int) $modelo->id,
            $modelo->usuario_legacy_id !== null ? (int) $modelo->usuario_legacy_id : null,
            $modelo->creado_por_usuario_id !== null ? (int) $modelo->creado_por_usuario_id : null,
            $modelo->nombre !== null ? (string) $modelo->nombre : null,
            (string) $modelo->usuario,
            $modelo->email !== null ? (string) $modelo->email : null,
            $modelo->clave !== null ? (string) $modelo->clave : null,
            (bool) $modelo->activo,
            $modelo->ultimo_acceso !== null ? (string) $modelo->ultimo_acceso : null,
            $roles,
            $modelo->getRawOriginal('permisos') !== null ? $this->normalizarPermisos($modelo->permisos ?? []) : null
        );
    }

    private function actorPuedeAdministrar(int $actorId): bool
    {
        $puede = false;
        $actor = $this->resolverActor($actorId);

        if ($actor instanceof UsuarioCoreModel) {
            $puede = $this->esTecnico($actor)
                || $this->permisoRepository->usuarioTienePermiso((int) $actor->id, 'usuarios.crear')
                || $this->permisoRepository->usuarioTienePermiso((int) $actor->id, 'usuarios.editar');
        }

        return $puede;
    }

    private function resolverActor(int $actorId): ?UsuarioCoreModel
    {
        $actor = UsuarioCoreModel::query()
            ->where(static function ($query) use ($actorId): void {
                $query->where('id', $actorId)->orWhere('usuario_legacy_id', $actorId);
            })
            ->where('activo', true)
            ->first();

        return $actor;
    }

    private function esAdministrador(UsuarioCoreModel $usuario): bool
    {
        $esAdministrador = (string) $usuario->rol === 'ADMIN'
            || $usuario->roles()->whereIn('nombre', ['Dueno', 'Administrador'])->where('roles.activo', true)->exists();

        return $esAdministrador;
    }

    private function actorPuedeGestionar(UsuarioCoreModel $actor, UsuarioCoreModel $objetivo): bool
    {
        $puede = false;

        if ($this->esTecnico($actor)) {
            $puede = true;
        } elseif (
            $this->esAdministrador($actor)
            || $this->permisoRepository->usuarioTienePermiso((int) $actor->id, 'usuarios.editar')
        ) {
            $nivelActor = $this->nivelJerarquia($this->nombreRolPrincipal($actor));
            $nivelObjetivo = $this->nivelJerarquia($this->nombreRolPrincipal($objetivo));
            $puede = (int) $objetivo->id === (int) $actor->id
                || (
                    (int) $objetivo->creado_por_usuario_id === (int) $actor->id
                    && !$this->esTecnico($objetivo)
                    && $nivelActor > $nivelObjetivo
                );
        }

        return $puede;
    }

    private function actorPuedeAsignarRol(UsuarioCoreModel $actor, RolModel $rol): bool
    {
        $puede = $this->actorPuedeAsignarNombreRol($actor, (string) $rol->nombre);

        return $puede;
    }

    private function actorPuedeAsignarNombreRol(UsuarioCoreModel $actor, string $nombreRol): bool
    {
        $nivelActor = $this->nivelJerarquia($this->nombreRolPrincipal($actor));
        $nivelObjetivo = $this->nivelJerarquia($nombreRol);
        $puede = $this->esTecnico($actor) || $nivelActor > $nivelObjetivo;

        return $puede;
    }

    /** @param array<int, string> $permisos */
    private function validarPermisosDelegados(UsuarioCoreModel $actor, array $permisos): void
    {
        $solicitados = array_values(array_diff($this->normalizarPermisos($permisos), ['__none']));
        $permitidos = [];

        foreach (PermisoModel::query()->where('activo', true)->pluck('codigo')->all() as $codigo) {
            $codigoTexto = (string) $codigo;
            $puedeDelegar = $this->esTecnico($actor)
                || $this->permisoRepository->usuarioTienePermiso((int) $actor->id, $codigoTexto);

            if ($puedeDelegar) {
                $permitidos[] = $codigoTexto;
            }
        }

        $permitidos = $this->estadoFuncionalidades->filtrarPermisos($permitidos);

        if (array_diff($solicitados, $permitidos) !== []) {
            throw new RuntimeException('No puede otorgar permisos que no posee o que pertenecen a módulos deshabilitados.');
        }
    }

    private function nombreRolPrincipal(UsuarioCoreModel $usuario): string
    {
        $rol = $usuario->roles()->where('roles.activo', true)->first();
        $nombre = $rol instanceof RolModel ? (string) $rol->nombre : '';

        return $nombre;
    }

    private function nivelJerarquia(string $nombreRol): int
    {
        $nombre = mb_strtolower(trim($nombreRol));
        $niveles = [
            'tecnico del sistema' => 100,
            'dueno' => 90,
            'dueño' => 90,
            'administrador' => 80,
            'gerente' => 70,
            'supervisor' => 60,
        ];
        $nivel = $niveles[$nombre] ?? 10;

        return $nivel;
    }

    /**
     * @param array<int, string> $codigos
     */
    private function guardarPlantillaRol(
        RolModel $rol,
        array $codigos,
        bool $actualizarExistente,
        bool $rolNuevo
    ): void {
        if ($rolNuevo || $actualizarExistente) {
            $ids = PermisoModel::query()
                ->where('activo', true)
                ->whereIn('codigo', $this->normalizarPermisos($codigos))
                ->pluck('id')
                ->all();
            $rol->permisos()->sync($ids);
        }
    }

    private function esTecnico(UsuarioCoreModel $usuario): bool
    {
        $esTecnico = $usuario->roles()->where('nombre', self::ROL_TECNICO)->exists();

        return $esTecnico;
    }

    /**
     * @return array<int, string>
     */
    private function normalizarPermisos(mixed $permisos): array
    {
        $lista = is_array($permisos) ? $permisos : [];
        $normalizados = array_map(static fn (mixed $permiso): string => trim((string) $permiso), $lista);
        $normalizados = array_filter($normalizados, static fn (string $permiso): bool => $permiso !== '');
        $normalizados = array_values(array_unique($normalizados));

        if ($normalizados === []) {
            $normalizados = ['__none'];
        }

        return $normalizados;
    }

    public function buscarCredencialesPorUsuario(string $usuario): ?CredencialesUsuario
    {
        $credenciales = null;
        $modelo = UsuarioCoreModel::query()->where('usuario', $usuario)->first();

        if ($modelo instanceof UsuarioCoreModel) {
            $clave = $modelo->getRawOriginal('clave');
            $credenciales = new CredencialesUsuario(
                (int) $modelo->getRawOriginal('id'),
                (string) $modelo->getRawOriginal('usuario'),
                $clave !== null ? (string) $clave : null,
                (string) $modelo->getRawOriginal('rol'),
                (int) $modelo->getRawOriginal('activo') === 1,
                PermisosUsuario::desdeLegacy($this->permisosDeSesion($modelo->getRawOriginal('permisos')))
            );
        }

        return $credenciales;
    }

    /**
     * Misma lectura que hacía el repositorio PDO histórico de la columna permisos.
     *
     * @return string[]
     */
    private function permisosDeSesion(mixed $valor): array
    {
        $permisos = [];

        if (is_array($valor)) {
            $permisos = array_values(array_filter(array_map('strval', $valor)));
        } else {
            $datos = json_decode((string) $valor, true);

            if (is_array($datos)) {
                $permisos = array_values(array_filter(array_map('strval', $datos)));
            }
        }

        return $permisos;
    }
}
