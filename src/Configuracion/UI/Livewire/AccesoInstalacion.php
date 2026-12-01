<?php

declare(strict_types=1);

namespace Ventas\Configuracion\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Ventas\Configuracion\Application\ActualizarConfiguracionAcceso;
use Ventas\Configuracion\Application\ConsultarConfiguracionAcceso;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Usuarios\Application\VerificarUsuarioSistema;

/**
 * Configuración › Acceso de la instalación en Livewire (UI-009). Reemplaza a AccesoController y su vista.
 * Sistema define el modo de acceso; con acceso local sin Sistema solo se ofrece el acceso administrativo.
 */
final class AccesoInstalacion extends Component
{
    use ConAvisos;

    #[Locked]
    public bool $esSistema = false;

    public string $modo = 'login';

    public string $usuarioLocalId = '0';

    public function mount(): void
    {
        $actorId = $this->actorId();
        $this->esSistema = app(VerificarUsuarioSistema::class)->ejecutar($actorId);
        $sesion = session('usuario_logueado', []);
        $esAccesoLocal = is_array($sesion) && ! empty($sesion['acceso_local']);

        if (! $this->esSistema && ! $esAccesoLocal) {
            throw new HttpException(403, 'Acceso denegado.');
        }

        if ($this->esSistema) {
            $datos = app(ConsultarConfiguracionAcceso::class)->ejecutar($actorId);
            $this->modo = (string) ($datos['acceso']['auth_modo'] ?? 'login');
            $this->usuarioLocalId = (string) (int) ($datos['acceso']['acceso_local_usuario_id'] ?? 0);
        }
    }

    public function guardar(): void
    {
        $modo = $this->modo;
        $usuarioLocalId = (int) $this->usuarioLocalId;
        $actorId = $this->actorId();
        $this->ejecutarConAviso(function () use ($modo, $usuarioLocalId, $actorId): void {
            app(ActualizarConfiguracionAcceso::class)->ejecutar($modo, $usuarioLocalId, $actorId);
        }, 'Acceso de la instalación actualizado correctamente.', [RuntimeException::class], campoError: 'general');
    }

    public function render(): View
    {
        $usuarios = [];

        if ($this->esSistema && $this->modo === 'local_directo') {
            // Estado mínimo (DEC-2026-11-27-02): la lista de usuarios se lee solo cuando se muestra.
            foreach (app(ConsultarConfiguracionAcceso::class)->ejecutar($this->actorId())['usuarios'] as $usuario) {
                $nombre = trim((string) ($usuario['nombre'] ?? ''));
                $usuarios[] = [
                    'id' => (int) $usuario['id'],
                    'etiqueta' => ($nombre !== '' ? $nombre : (string) $usuario['usuario']) . ' (' . $usuario['usuario'] . ')',
                ];
            }
        }

        $vista = view('configuracion::livewire.acceso-instalacion', ['usuarios' => $usuarios])
            ->extends('core::layouts.base', ['title' => 'Acceso de la instalación'])
            ->section('contenido');

        return $vista;
    }

    private function actorId(): int
    {
        $usuario = session('usuario_logueado', []);
        $actorId = is_array($usuario) ? (int) ($usuario['id'] ?? 0) : 0;

        return $actorId;
    }
}
