<?php

declare(strict_types=1);

namespace Ventas\Configuracion\UI\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Livewire\Component;
use Livewire\WithFileUploads;
use RuntimeException;
use Ventas\Configuracion\Application\GuardarConfiguracion;
use Ventas\Configuracion\Application\ObtenerConfiguracionFiscal;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Monedas\Application\ObtenerCatalogoMonedas;

/**
 * Configuración › Datos del negocio en Livewire (UI-012). Reemplaza a ConfiguracionController::ventas/guardarVentas.
 * Mismas validaciones y mismas claves guardadas (ventas_comprobante_*). La imagen se sube con Livewire y se guarda,
 * como antes, en publico/assets/img/ventas_encabezado.<ext>; la sirve configuracion.ventas.imagen.
 */
final class DatosNegocio extends Component
{
    use ConAvisos;
    use WithFileUploads;

    public const FORMATOS = [
        '58' => '58 mm', '80' => '80 mm', 'a4' => 'A4', 'carta' => 'Carta', 'oficio' => 'Oficio', 'a5' => 'A5', 'a6' => 'A6',
        '57' => 'Ticket 57 mm', '76' => 'Ticket 76 mm', '112' => 'Ticket 112 mm (etiquetas/POS)',
    ];

    public const DIAS = [
        'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo',
        'Lunes a Viernes', 'Lunes a Sábado', 'Martes a Viernes', 'Sábado y Domingo', 'Todos los días',
    ];

    /** clave guardada => [clave leída en la configuración, etiqueta, tipo, ejemplo] */
    public const CAMPOS = [
        'nombre_comercio' => ['nombre_comercio', 'Nombre comercial', 'text', 'Nombre visible'],
        'razon_social' => ['razon_social', 'Razón social', 'text', 'Razón social'],
        'cuit' => ['cuit', 'CUIT', 'text', 'XX-XXXXXXXX-X'],
        'ingresos_brutos' => ['ingresos_brutos', 'Ingresos Brutos', 'text', 'Número de inscripción'],
        'direccion' => ['direccion_comercio', 'Dirección', 'text', 'Calle y número'],
        'ciudad' => ['ciudad', 'Ciudad', 'text', 'Ciudad'],
        'provincia' => ['provincia', 'Provincia', 'text', 'Provincia'],
        'codigo_postal' => ['codigo_postal', 'Código Postal', 'text', 'Código postal'],
        'telefono' => ['telefono_comercio', 'Teléfono', 'tel', 'Teléfono'],
        'whatsapp' => ['whatsapp', 'WhatsApp', 'tel', 'WhatsApp'],
        'email' => ['email', 'Email', 'email', 'correo@ejemplo.com'],
        'instagram' => ['instagram', 'Instagram', 'text', '@usuario'],
        'facebook' => ['facebook', 'Facebook', 'text', 'Página o usuario'],
        'sitio_web' => ['sitio_web', 'Sitio web', 'url', 'https://ejemplo.com'],
    ];

    public string $formato = '80';

    public string $pais = '';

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
        $empresa = $this->empresa();
        $this->formato = array_key_exists((string) ($empresa['formato_impresion_ticket'] ?? '80'), self::FORMATOS)
            ? (string) $empresa['formato_impresion_ticket']
            : '80';
        $this->pais = (string) ($empresa['pais_comercio'] ?? 'AR');
        $this->pie = (string) ($empresa['texto_pie_ticket'] ?? '');
        $this->monocromatica = (string) ($empresa['adaptar_imagen_monocromatica'] ?? '0') === '1';
        $this->tieneImagen = (string) ($empresa['logo_ticket'] ?? '') !== '';

        foreach (self::CAMPOS as $clave => [$leida]) {
            $this->campos[$clave] = (string) ($empresa[$leida] ?? '');
            $this->imprimir[$clave] = (string) ($empresa['imprimir_' . $clave] ?? '1') === '1';
        }

        $horarios = json_decode((string) ($empresa['horario_comercial'] ?? '[]'), true);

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
        $paises = array_column($this->paises(), 'codigo');
        $pais = strtoupper(trim($this->pais));
        $errores = [];

        if (! array_key_exists($this->formato, self::FORMATOS)) {
            $errores['formato'] = 'Seleccione un formato de impresión válido.';
        }

        if ($pais !== '' && ! in_array($pais, $paises, true)) {
            $errores['pais'] = 'Seleccione un país válido.';
        }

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
            $this->ejecutarConAviso(function () use ($pais): void {
                $imagen = $this->rutaImagen();
                $datos = $this->datos($pais, $imagen);

                if (! app(Container::class)->get(GuardarConfiguracion::class)->ejecutar($datos)) {
                    throw new RuntimeException('No se pudo guardar la Configuración de Ventas.');
                }

                $this->tieneImagen = $imagen !== '';
                $this->eliminarImagen = false;
                $this->imagen = null;
                $this->version++;
            }, 'Configuración de Ventas guardada correctamente.', [RuntimeException::class], campoError: 'general');
        }
    }

    public function render(): View
    {
        $vista = view('configuracion::livewire.datos-negocio', [
            'paises' => $this->paises(),
            'vistaPrevia' => $this->vistaPrevia(),
        ])->extends('core::layouts.base', ['title' => 'Datos del negocio'])->section('contenido');

        return $vista;
    }

    private function vistaPrevia(): string
    {
        $url = '';

        if ($this->imagen !== null && $this->getErrorBag()->missing('imagen') && method_exists($this->imagen, 'temporaryUrl')) {
            $url = $this->imagen->temporaryUrl();
        } elseif ($this->tieneImagen && ! $this->eliminarImagen) {
            $url = route('configuracion.ventas.imagen') . '?v=' . $this->version;
        }

        return $url;
    }

    /** Guarda la imagen subida donde la guardaba la pantalla anterior y devuelve la ruta a registrar. */
    private function rutaImagen(): string
    {
        $ruta = (string) ($this->empresa()['logo_ticket'] ?? '');

        if ($this->eliminarImagen) {
            $ruta = '';
        } elseif ($this->imagen !== null) {
            $extension = strtolower((string) $this->imagen->getClientOriginalExtension());
            $carpeta = base_path('publico/assets/img');

            if (! is_dir($carpeta) && ! mkdir($carpeta, 0777, true) && ! is_dir($carpeta)) {
                throw new RuntimeException('No se pudo crear la carpeta publico/assets/img.');
            }

            if (! copy((string) $this->imagen->getRealPath(), $carpeta . '/ventas_encabezado.' . $extension)) {
                throw new RuntimeException('No se pudo guardar la imagen. Revisá los permisos de publico/assets/img.');
            }

            $ruta = 'publico/assets/img/ventas_encabezado.' . $extension;
        }

        return $ruta;
    }

    /** @return array<string, string> */
    private function datos(string $pais, string $imagen): array
    {
        $horarios = json_encode(array_values($this->horarios), JSON_UNESCAPED_UNICODE);

        if ($horarios === false) {
            throw new InvalidArgumentException('La configuración de horarios no es válida.');
        }

        $datos = [
            'pais_comercio' => $pais,
            'ventas_comprobante_horarios' => $horarios,
            'ventas_comprobante_imagen' => $imagen,
            'ventas_comprobante_adaptar_monocromatica' => $this->monocromatica ? '1' : '0',
            'ventas_comprobante_formato' => $this->formato,
            'ventas_comprobante_pie' => trim($this->pie),
            'ventas_comprobante_imprimir_horarios' => '1',
        ];

        foreach (array_keys(self::CAMPOS) as $clave) {
            $datos['ventas_comprobante_' . $clave] = trim((string) ($this->campos[$clave] ?? ''));
            $datos['ventas_comprobante_imprimir_' . $clave] = ($this->imprimir[$clave] ?? false) ? '1' : '0';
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

    /** @return array<string, mixed> */
    private function empresa(): array
    {
        $fiscal = app(Container::class)->get(ObtenerConfiguracionFiscal::class)->ejecutar();
        $empresa = is_array($fiscal['empresa'] ?? null) ? $fiscal['empresa'] : [];

        return $empresa;
    }

    /** @return list<array<string, mixed>> */
    private function paises(): array
    {
        $catalogo = app(Container::class)->get(ObtenerCatalogoMonedas::class)->ejecutar();
        $paises = array_values((array) ($catalogo['paises'] ?? []));

        return $paises;
    }
}
