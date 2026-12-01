<?php

declare(strict_types=1);

namespace Ventas\Backups\UI\Livewire;

use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;
use Ventas\Backups\Application\ConfiguracionBackups;
use Ventas\Backups\Application\ConsultarEstadoBackups;
use Ventas\Backups\Application\GestionarBackups;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Core\UI\Livewire\ConPermisos;
use Ventas\Core\UI\Livewire\ConPorPagina;

/**
 * Administrador › Backups en Livewire (UI-015). Reemplaza la vista, el JavaScript y las rutas JSON de BackupsController;
 * la descarga sigue en BackupsController::descargar (un archivo grande no conviene enviarlo por Livewire).
 * Ver: backups.ver (ruta). Crear, configurar, subir a Backblaze y eliminar: backups.crear, como antes.
 */
final class Backups extends Component
{
    use ConAvisos;
    use ConPermisos;
    use ConPorPagina;
    use WithPagination;

    public string $ruta = '';

    public string $automatico = '0';

    public string $hora = '22:00';

    public string $zona = '';

    public string $retencion = '30';

    #[Locked]
    public ?string $eliminando = null;

    public function mount(): void
    {
        $this->cargarConfiguracion(app(ConfiguracionBackups::class)->obtener());
    }

    public function crear(): void
    {
        if ($this->exigirPermiso('backups.crear')) {
            $advertencia = '';
            $this->ejecutarConAviso(function () use (&$advertencia): void {
                $backup = app(GestionarBackups::class)->crear();
                $advertencia = (string) ($backup['advertencia'] ?? '');
            }, 'Backup creado correctamente.', [RuntimeException::class]);

            if ($advertencia !== '') {
                $this->dispatch('aviso', tipo: 'advertencia', mensaje: $advertencia);
            }
        }
    }

    public function guardarConfiguracion(): void
    {
        $datos = $this->validate([
            'ruta' => 'required|string|max:240',
            'automatico' => 'required|in:0,1',
            'hora' => 'required|date_format:H:i',
            'zona' => 'required|timezone',
            'retencion' => 'required|integer|min:1|max:3650',
        ]);

        if ($this->exigirPermiso('backups.crear')) {
            $guardada = [];
            $this->ejecutarConAviso(function () use ($datos, &$guardada): void {
                $guardada = app(ConfiguracionBackups::class)->guardar(array_merge($datos, ['automatico' => $datos['automatico'] === '1']));
            }, 'Configuración de backups guardada correctamente.', [RuntimeException::class], campoError: ['carpeta' => 'ruta', 'directorio' => 'ruta', 'zona' => 'zona', 'hora' => 'hora', '*' => 'general']);

            if ($guardada !== []) {
                $this->cargarConfiguracion($guardada);
            }
        }
    }

    public function subirBackblaze(): void
    {
        if ($this->exigirPermiso('backups.crear')) {
            $this->ejecutarConAviso(function (): void {
                app(GestionarBackups::class)->subir();
            }, 'Copia externa confirmada en Backblaze.', [RuntimeException::class]);
        }
    }

    public function confirmarEliminar(string $nombre): void
    {
        $this->eliminando = $nombre;
    }

    public function cancelarEliminar(): void
    {
        $this->eliminando = null;
    }

    public function eliminar(): void
    {
        $nombre = (string) $this->eliminando;

        if ($nombre !== '' && $this->exigirPermiso('backups.crear')) {
            $this->ejecutarConAviso(function () use ($nombre): void {
                app(GestionarBackups::class)->eliminar($nombre);
            }, 'Backup eliminado correctamente.', [RuntimeException::class]);
        }

        $this->eliminando = null;
    }

    public function render(): View
    {
        $estado = app(ConsultarEstadoBackups::class)->ejecutar();
        $archivos = array_values((array) ($estado['archivos'] ?? []));
        $paginas = max(1, (int) ceil(count($archivos) / $this->porPaginaValido()));
        $pagina = min(max(1, (int) $this->getPage()), $paginas);
        $vista = view('backups::livewire.backups', [
            'estado' => $estado,
            'archivos' => array_slice($archivos, ($pagina - 1) * $this->porPaginaValido(), $this->porPaginaValido()),
            'pagina' => $pagina,
            'paginas' => $paginas,
            'puedeCrear' => $this->permitido('backups.crear'),
        ])->extends('core::layouts.base', ['title' => 'Backups'])->section('contenido');

        return $vista;
    }

    /** @param array<string, mixed> $configuracion */
    private function cargarConfiguracion(array $configuracion): void
    {
        $this->ruta = (string) $configuracion['ruta'];
        $this->automatico = $configuracion['automatico'] ? '1' : '0';
        $this->hora = (string) $configuracion['hora'];
        $this->zona = (string) $configuracion['zona'];
        $this->retencion = (string) $configuracion['retencion'];
    }
}
