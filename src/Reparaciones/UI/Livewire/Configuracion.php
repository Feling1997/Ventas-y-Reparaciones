<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\UI\Livewire;

use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Component;
use Livewire\WithFileUploads;
use Ventas\Configuracion\Application\ObtenerConfiguracionFiscal;
use Ventas\Core\Domain\Valores\SistemasInstalados;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Reparaciones\UI\ReparacionesPantalla;

/**
 * Reparaciones › Datos del negocio en Livewire (UI-023). Reemplaza ReparacionesController::configuracion/guardarConfiguracion.
 * Mismas claves y validaciones (GuardarConfiguracionReparaciones); la imagen se sigue sirviendo con reparaciones.configuracion.imagen.
 * UI-031: con Ventas instalado y sus datos del negocio cargados aparece «Usar datos de Ventas», que copia esos datos al
 * formulario (comunes: Configuracion es de los dos sistemas); se guardan con Guardar. La imagen no se copia.
 */
final class Configuracion extends Component
{
    use ConAvisos;
    use WithFileUploads;

    /** clave de Reparaciones => [clave leída de los datos del negocio de Ventas, sufijo de imprimir_ en Ventas] */
    public const EQUIVALENCIAS_VENTAS = [
        'nombre_comercio' => ['nombre_comercio', 'nombre_comercio'], 'razon_social' => ['razon_social', 'razon_social'],
        'cuit' => ['cuit', 'cuit'], 'ingresos_brutos' => ['ingresos_brutos', 'ingresos_brutos'],
        'direccion_comercio' => ['direccion_comercio', 'direccion'], 'ciudad' => ['ciudad', 'ciudad'],
        'provincia' => ['provincia', 'provincia'], 'codigo_postal' => ['codigo_postal', 'codigo_postal'],
        'telefono_comercio' => ['telefono_comercio', 'telefono'], 'whatsapp' => ['whatsapp', 'whatsapp'],
        'email' => ['email', 'email'], 'instagram' => ['instagram', 'instagram'],
        'facebook' => ['facebook', 'facebook'], 'sitio_web' => ['sitio_web', 'sitio_web'],
    ];

    public const FORMATOS = [
        '58' => '58 mm', '80' => '80 mm', 'a4' => 'A4', 'carta' => 'Carta', 'oficio' => 'Oficio', 'a5' => 'A5', 'a6' => 'A6',
        '57' => 'Ticket 57 mm', '76' => 'Ticket 76 mm', '112' => 'Ticket 112 mm (etiquetas/POS)',
    ];

    public const DIAS = [
        'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo',
        'Lunes a Viernes', 'Lunes a Sábado', 'Martes a Viernes', 'Sábado y Domingo', 'Todos los días',
    ];

    /** clave => [etiqueta, tipo, ejemplo]; se imprime según imprimir_<clave>. */
    public const CAMPOS = [
        'nombre_comercio' => ['Nombre del comercio', 'text', 'Nombre visible'],
        'razon_social' => ['Razón social', 'text', 'Razón social'],
        'cuit' => ['CUIT', 'text', 'XX-XXXXXXXX-X'],
        'ingresos_brutos' => ['Ingresos Brutos', 'text', 'Número de inscripción'],
        'direccion_comercio' => ['Dirección', 'text', 'Calle y número'],
        'ciudad' => ['Ciudad', 'text', 'Ciudad'],
        'provincia' => ['Provincia', 'text', 'Provincia'],
        'codigo_postal' => ['Código postal', 'text', 'Código postal'],
        'telefono_comercio' => ['Teléfono', 'tel', 'Teléfono'],
        'whatsapp' => ['WhatsApp', 'tel', 'WhatsApp'],
        'email' => ['Email', 'email', 'correo@ejemplo.com'],
        'instagram' => ['Instagram', 'text', '@usuario'],
        'facebook' => ['Facebook', 'text', 'Página o usuario'],
        'sitio_web' => ['Sitio web', 'url', 'https://ejemplo.com'],
    ];

    public string $formato = '80';

    /** @var array<string, string> */
    public array $campos = [];

    /** @var array<string, bool> */
    public array $imprimir = [];

    /** @var list<array{dias: string, desde: string, hasta: string}> */
    public array $horarios = [];

    public string $pie = '';

    public bool $monocromatica = false;

    public bool $tieneImagen = false;

    public bool $eliminarImagen = false;

    public int $version = 0;

    /** @var UploadedFile|null */
    public $imagen = null;

    public function mount(): void
    {
        $configuracion = (new ReparacionesPantalla())->configuracion();
        $formato = (string) ($configuracion['formato_impresion'] ?? '80');
        $this->formato = array_key_exists($formato, self::FORMATOS) ? $formato : '80';
        $this->pie = (string) ($configuracion['texto_ticket'] ?? '');
        $this->monocromatica = (string) ($configuracion['adaptar_imagen_monocromatica'] ?? '0') === '1';
        $this->tieneImagen = (string) ($configuracion['imagen_encabezado'] ?? '') !== '';

        foreach (array_keys(self::CAMPOS) as $clave) {
            $this->campos[$clave] = (string) ($configuracion[$clave] ?? '');
            $this->imprimir[$clave] = (string) ($configuracion['imprimir_' . $clave] ?? '1') === '1';
        }

        $horarios = json_decode((string) ($configuracion['horario_comercial'] ?? '[]'), true);

        foreach (is_array($horarios) ? $horarios : [] as $horario) {
            if (is_array($horario)) {
                $this->horarios[] = self::horarioNormalizado($horario);
            }
        }
    }

    public function updatedImagen(): void
    {
        $this->resetValidation('imagen');
        $this->validateOnly('imagen', $this->reglasImagen(), $this->mensajesImagen());
        $this->eliminarImagen = false;
    }

    public function quitarImagen(): void
    {
        $this->imagen = null;
        $this->eliminarImagen = true;
        $this->resetValidation('imagen');
    }

    public function agregarHorario(): void
    {
        $this->horarios[] = self::horarioNormalizado([]);
    }

    public function quitarHorario(int $indice): void
    {
        unset($this->horarios[$indice]);
        $this->horarios = array_values($this->horarios);
    }

    public function guardar(): void
    {
        $this->resetValidation();
        $this->validate($this->reglasImagen(), $this->mensajesImagen());
        $errores = [];

        foreach ($this->horarios as $indice => $horario) {
            $valido = in_array($horario['dias'] ?? '', self::DIAS, true)
                && preg_match('/^\d{2}:\d{2}$/', (string) ($horario['desde'] ?? '')) === 1
                && preg_match('/^\d{2}:\d{2}$/', (string) ($horario['hasta'] ?? '')) === 1;

            if (! $valido) {
                $errores['horarios.' . $indice] = 'Complete los días y el horario.';
            }
        }

        foreach ($errores as $campo => $mensaje) {
            $this->addError($campo, $mensaje);
        }

        if ($errores === []) {
            $resultado = (new ReparacionesPantalla())->guardarConfiguracion($this->datos());
            $equivalentes = ['formato_impresion' => 'formato', 'imagen_encabezado' => 'imagen'];

            foreach ((array) ($resultado['errors'] ?? []) as $campo => $mensaje) {
                $this->addError($equivalentes[$campo] ?? (string) $campo, (string) $mensaje);
            }

            // Con errores por campo ya quedan marcados en rojo debajo de cada uno: no se agrega otro mensaje.
            $guardado = (array) ($resultado['errors'] ?? []) === [] && $this->ejecutarConAviso(function () use ($resultado): void {
                if (($resultado['ok'] ?? false) !== true) {
                    throw new DomainException((string) ($resultado['mensaje'] ?? 'Revise la configuración indicada.'));
                }
            }, (string) ($resultado['mensaje'] ?? 'Configuración de reparaciones guardada.'), campoError: 'general');

            if ($guardado) {
                $configuracion = (array) ($resultado['configuracion'] ?? []);
                $this->tieneImagen = (string) ($configuracion['imagen_encabezado'] ?? '') !== '';
                $this->eliminarImagen = false;
                $this->imagen = null;
                $this->version++;
            }
        }
    }

    /** Copia al formulario los datos del negocio cargados en Ventas; quedan sin guardar hasta presionar Guardar. */
    public function usarDatosVentas(): void
    {
        $empresa = $this->empresaVentas();

        if ($empresa !== []) {
            foreach (self::EQUIVALENCIAS_VENTAS as $clave => [$leida, $imprimir]) {
                $this->campos[$clave] = (string) ($empresa[$leida] ?? '');
                $this->imprimir[$clave] = (string) ($empresa['imprimir_' . $imprimir] ?? '1') === '1';
            }

            $formato = (string) ($empresa['formato_impresion_ticket'] ?? $this->formato);
            $this->formato = array_key_exists($formato, self::FORMATOS) ? $formato : $this->formato;
            $this->pie = (string) ($empresa['texto_pie_ticket'] ?? $this->pie);
            $this->monocromatica = (string) ($empresa['adaptar_imagen_monocromatica'] ?? '0') === '1';
            $horarios = json_decode((string) ($empresa['horario_comercial'] ?? '[]'), true);
            $this->horarios = [];

            foreach (is_array($horarios) ? $horarios : [] as $horario) {
                if (is_array($horario)) {
                    $this->horarios[] = self::horarioNormalizado($horario);
                }
            }

            $this->dispatch('aviso', tipo: 'info', mensaje: 'Datos de Ventas copiados. Presioná Guardar para conservarlos.');
        }
    }

    public function render(): View
    {
        $vista = view('reparaciones::livewire.configuracion', [
            'vistaPrevia' => $this->vistaPrevia(),
            'hayDatosVentas' => $this->empresaVentas() !== [],
        ])->extends('core::layouts.base', ['title' => 'Datos del negocio'])->section('contenido');

        return $vista;
    }

    /**
     * Datos del negocio de Ventas, solo si Ventas está instalado y tiene al menos un dato cargado.
     * @return array<string, mixed>
     */
    private function empresaVentas(): array
    {
        $empresa = [];

        if (app(SistemasInstalados::class)->instalado(SistemasInstalados::VENTAS)) {
            $fiscal = app(Container::class)->get(ObtenerConfiguracionFiscal::class)->ejecutar();
            $candidata = is_array($fiscal['empresa'] ?? null) ? $fiscal['empresa'] : [];
            $cargados = array_filter(
                array_column(self::EQUIVALENCIAS_VENTAS, 0),
                static fn (string $leida): bool => trim((string) ($candidata[$leida] ?? '')) !== ''
            );
            $empresa = $cargados !== [] ? $candidata : [];
        }

        return $empresa;
    }

    private function vistaPrevia(): string
    {
        $url = '';

        if ($this->imagen !== null && $this->getErrorBag()->missing('imagen') && method_exists($this->imagen, 'temporaryUrl')) {
            $url = $this->imagen->temporaryUrl();
        } elseif ($this->tieneImagen && ! $this->eliminarImagen) {
            $url = route('reparaciones.configuracion.imagen') . '?v=' . $this->version;
        }

        return $url;
    }

    /** @return array<string, mixed> */
    private function datos(): array
    {
        $horarios = json_encode(array_values($this->horarios), JSON_UNESCAPED_UNICODE);
        $datos = [
            'formato_impresion' => $this->formato,
            'horario_comercial' => $horarios === false ? '[]' : $horarios,
            'imprimir_horario_comercial' => '1',
            'texto_ticket' => trim($this->pie),
            'adaptar_imagen_monocromatica' => $this->monocromatica ? '1' : '0',
            'imagen_encabezado_archivo' => $this->imagen,
            'eliminar_imagen' => $this->eliminarImagen ? '1' : '0',
        ];

        foreach (array_keys(self::CAMPOS) as $clave) {
            $datos[$clave] = trim((string) ($this->campos[$clave] ?? ''));
            $datos['imprimir_' . $clave] = ($this->imprimir[$clave] ?? false) ? '1' : '0';
        }

        return $datos;
    }

    /** @return array<string, list<string>> */
    private function reglasImagen(): array
    {
        $reglas = ['imagen' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120']];

        return $reglas;
    }

    /** @return array<string, string> */
    private function mensajesImagen(): array
    {
        $mensaje = 'Seleccione una imagen JPG, PNG o WEBP de hasta 5 MB.';
        $mensajes = ['imagen.file' => $mensaje, 'imagen.mimes' => $mensaje, 'imagen.max' => $mensaje, 'imagen.uploaded' => $mensaje];

        return $mensajes;
    }

    /** @param array<string, mixed> $horario @return array{dias: string, desde: string, hasta: string} */
    private static function horarioNormalizado(array $horario): array
    {
        $hora = static fn (mixed $valor, string $predeterminada): string => is_string($valor) && preg_match('/^\d{2}:\d{2}$/', $valor) === 1 ? $valor : $predeterminada;
        $normalizado = [
            'dias' => in_array($horario['dias'] ?? null, self::DIAS, true) ? (string) $horario['dias'] : 'Lunes a Viernes',
            'desde' => $hora($horario['desde'] ?? null, '08:00'),
            'hasta' => $hora($horario['hasta'] ?? null, '12:00'),
        ];

        return $normalizado;
    }
}
