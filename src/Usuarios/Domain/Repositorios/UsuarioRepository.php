<?php

declare(strict_types=1);

namespace Ventas\Usuarios\Domain\Repositorios;

use Ventas\Usuarios\Domain\Entidades\CredencialesUsuario;
use Ventas\Usuarios\Domain\Entidades\UsuarioCore;

interface UsuarioRepository
{
    /**
     * @return UsuarioCore[]
     */
    public function listar(): array;

    /**
     * @return UsuarioCore[]
     */
    public function listarParaActor(int $actorId): array;

    public function buscarPorId(int $id): ?UsuarioCore;

    public function buscarPorLegacyId(int $legacyId): ?UsuarioCore;

    public function autenticarSistema(string $usuario, string $clave): ?UsuarioCore;

    public function buscarCredencialesPorUsuario(string $usuario): ?CredencialesUsuario;

    public function guardar(array $datos, int $actorId): UsuarioCore;

    public function cambiarEstado(int $id, bool $activo, int $actorId): bool;

    public function eliminar(int $id, int $actorId): bool;

    public function cambiarClave(
        int $id,
        string $claveActual,
        string $clave,
        string $confirmacion,
        int $actorId
    ): bool;

    public function asignarRol(int $usuarioId, int $rolId): bool;

    public function sincronizarLegacy(array $usuarioSesion, int $rolId): UsuarioCore;

    public function asegurarUsuarioTecnico(): void;
}
