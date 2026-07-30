<?php

declare(strict_types=1);

namespace Ventas\Core\Usuarios\Application;

use Ventas\Core\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Core\Roles\Domain\Repositorios\RolRepository;
use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class ListarPanelUsuarios
{
    public function __construct(
        private readonly UsuarioRepository $usuarioRepository,
        private readonly RolRepository $rolRepository,
        private readonly PermisoRepository $permisoRepository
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

        foreach ($this->rolRepository->listar() as $rol) {
            $datosRol = $rol->comoArray();
            $datosRol['permisos'] = $rol->id() !== null ? $this->permisoRepository->permisosDeRol($rol->id()) : [];
            $nombreRol = (string) ($datosRol['nombre'] ?? '');
            $visible = $esTecnico
                || ($esAdministrador && !in_array($nombreRol, ['Tecnico del sistema', 'Dueno'], true))
                || in_array($nombreRol, $rolesActor, true);

            if ($visible) {
                $roles[] = $datosRol;
            }
        }

        $panel = [
            'usuarios' => array_map(
                static fn ($usuario): array => $usuario->comoArray(),
                $this->usuarioRepository->listarParaActor($actorId)
            ),
            'roles' => $roles,
            'permisos' => array_map(static fn ($permiso): array => $permiso->comoArray(), $this->permisoRepository->listar()),
        ];

        return $panel;
    }
}
