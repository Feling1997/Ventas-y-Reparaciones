<?php

declare(strict_types=1);

namespace Ventas\Auth\Application;

use Ventas\Auth\Domain\Repositorios\SesionAuthRepository;
use Ventas\Configuracion\Application\EstadoFuncionalidades;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Permisos\Domain\Repositorios\PermisoRepository;
use Ventas\Core\Usuarios\Domain\Repositorios\UsuarioRepository;

final class IniciarAccesoLocal
{
    public function __construct(
        private readonly UsuarioRepository $usuarioRepository,
        private readonly PermisoRepository $permisoRepository,
        private readonly EstadoFuncionalidades $estadoFuncionalidades
    ) {
    }

    public function ejecutar(
        bool $solicitudLocal,
        ConfiguracionRepository $configuracionRepository,
        SesionAuthRepository $sesionRepository
    ): ?array {
        $configuracion = $configuracionRepository->obtenerGeneral();
        $usuarioId = (int) ($configuracion['acceso_local_usuario_id'] ?? 0);
        $usuario = $usuarioId > 0 ? $this->usuarioRepository->buscarPorId($usuarioId) : null;
        $datos = $usuario?->comoArray() ?? [];
        $roles = (array) ($datos['roles'] ?? []);
        $rol = (array) ($roles[0] ?? []);
        $permitido = $solicitudLocal
            && (string) ($configuracion['auth_modo'] ?? 'login') === 'local_directo'
            && $usuario !== null
            && $usuario->activo()
            && ! (bool) ($datos['es_tecnico'] ?? false)
            && (bool) ($rol['activo'] ?? false);
        $sesion = null;

        if ($permitido) {
            $permisos = (bool) ($datos['permisos_personalizados'] ?? false)
                ? (array) ($datos['permisos'] ?? [])
                : $this->permisosRoles($roles);
            $sesion = [
                'id' => (int) ($datos['id'] ?? 0),
                'usuario' => (string) ($datos['usuario'] ?? ''),
                'rol' => (string) ($rol['nombre'] ?? 'Usuario'),
                'permisos' => $this->estadoFuncionalidades->filtrarPermisos(
                    array_values(array_filter(array_map('strval', $permisos)))
                ),
                'acceso_local' => true,
            ];
            $sesionRepository->guardarUsuario($sesion);
        }

        return $sesion;
    }

    /** @param array<int, array<string, mixed>> $roles @return array<int, string> */
    private function permisosRoles(array $roles): array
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
}
