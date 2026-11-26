<?php

declare(strict_types=1);

namespace Ventas\Core\Usuarios\Application;

use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Core\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Core\Roles\Domain\Repositorios\RolRepository;
use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class ListarPanelUsuarios
{
    public function __construct(
        private readonly UsuarioRepository $usuarioRepository,
        private readonly RolRepository $rolRepository,
        private readonly PermisoRepository $permisoRepository,
        private readonly EstadoFuncionalidades $estadoFuncionalidades
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function ejecutar(int $actorId): array
    {
        $roles = [];
        $actor = $this->usuarioRepository->buscarPorId($actorId)
            ?? $this->usuarioRepository->buscarPorLegacyId($actorId);
        $datosActor = $actor?->comoArray() ?? [];
        $rolesActor = array_column((array) ($datosActor['roles'] ?? []), 'nombre');
        $esTecnico = in_array('Tecnico del sistema', $rolesActor, true);
        $esAdministrador = $esTecnico
            || in_array('Administrador', $rolesActor, true)
            || in_array('Dueno', $rolesActor, true);
        $nivelActor = $this->nivelJerarquia((string) ($rolesActor[0] ?? ''));

        foreach ($this->rolRepository->listar() as $rol) {
            $datosRol = $rol->comoArray();
            $datosRol['permisos'] = $rol->id() !== null ? $this->permisoRepository->permisosDeRol($rol->id()) : [];
            $nombreRol = (string) ($datosRol['nombre'] ?? '');
            $visible = $esTecnico
                || ($esAdministrador && $nivelActor > $this->nivelJerarquia($nombreRol))
                || in_array($nombreRol, $rolesActor, true);

            if ($visible) {
                $roles[] = $datosRol;
            }
        }

        $permisos = [];

        foreach ($this->permisoRepository->listar() as $permiso) {
            $codigo = $permiso->codigo();
            $modulo = $this->estadoFuncionalidades->moduloDePermiso($codigo);
            $habilitado = $modulo === null || $this->estadoFuncionalidades->habilitada($modulo);
            $delegable = $esTecnico || $this->permisoRepository->usuarioTienePermiso($actorId, $codigo);

            if ($habilitado && $delegable) {
                $permisos[] = $permiso->comoArray();
            }
        }

        $usuarios = [];

        foreach ($this->usuarioRepository->listarParaActor($actorId) as $usuario) {
            $datosUsuario = $usuario->comoArray();
            $permisosUsuario = (bool) ($datosUsuario['permisos_personalizados'] ?? false)
                ? (array) ($datosUsuario['permisos'] ?? [])
                : $this->permisosDeRoles((array) ($datosUsuario['roles'] ?? []));
            $datosUsuario['permisos'] = $this->estadoFuncionalidades->filtrarPermisos($permisosUsuario);
            $usuarios[] = $datosUsuario;
        }

        $panel = [
            'usuarios' => $usuarios,
            'roles' => $roles,
            'permisos' => $permisos,
        ];

        return $panel;
    }

    /** @param array<int, array<string, mixed>> $roles @return array<int, string> */
    private function permisosDeRoles(array $roles): array
    {
        $permisos = [];

        foreach ($roles as $rol) {
            if ((bool) ($rol['activo'] ?? false)) {
                $permisos = array_merge(
                    $permisos,
                    $this->permisoRepository->permisosDeRol((int) ($rol['id'] ?? 0))
                );
            }
        }

        return array_values(array_unique($permisos));
    }

    private function nivelJerarquia(string $nombreRol): int
    {
        $niveles = [
            'tecnico del sistema' => 100,
            'dueno' => 90,
            'dueño' => 90,
            'administrador' => 80,
            'gerente' => 70,
            'supervisor' => 60,
        ];
        $nivel = $niveles[mb_strtolower(trim($nombreRol))] ?? 10;

        return $nivel;
    }
}
