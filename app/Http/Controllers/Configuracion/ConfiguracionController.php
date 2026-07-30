<?php

declare(strict_types=1);

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Ventas\Configuracion\Application\GuardarArchivoConfiguracion;
use Ventas\Configuracion\Application\GuardarConfiguracion;
use Ventas\Configuracion\Application\ObtenerConfiguracionFiscal;
use Ventas\Configuracion\Application\ObtenerConfiguracionGeneral;
use Ventas\Core\Domain\Servicios\FormatoImpresionComprobante;
use Ventas\Core\Infrastructure\Container\Container;

final class ConfiguracionController extends Controller
{
    public function index(Container $container): View
    {
        /** @var ObtenerConfiguracionGeneral $obtenerConfiguracionGeneral */
        $obtenerConfiguracionGeneral = $container->get(ObtenerConfiguracionGeneral::class);
        $vista = view('configuracion.index', [
            'configuracion' => $obtenerConfiguracionGeneral->ejecutar(),
        ]);

        return $vista;
    }

    public function guardar(Request $request, Container $container): JsonResponse
    {
        /** @var GuardarConfiguracion $guardarConfiguracion */
        $guardarConfiguracion = $container->get(GuardarConfiguracion::class);
        $datos = [
            'moneda_principal' => (string) $request->input('moneda_principal', 'ARS'),
            'dolar_compra' => (string) $request->input('dolar_compra', '0'),
            'dolar_venta' => (string) $request->input('dolar_venta', '0'),
            'dolar_fecha_actualizacion' => (string) $request->input('dolar_fecha_actualizacion', date('Y-m-d')),
            'productos_cotizacion_dolar' => (string) $request->input('dolar_venta', '0'),
            'ventas_interes_predeterminado' => (string) $request->input('ventas_interes_predeterminado', '0'),
            'ventas_tipo_interes_predeterminado' => (string) $request->input('ventas_tipo_interes_predeterminado', 'TOTAL'),
            'ventas_cuotas_maximas' => (string) $request->input('ventas_cuotas_maximas', '12'),
            'ventas_aviso_vencimiento_dias' => (string) $request->input('ventas_aviso_vencimiento_dias', '3'),
        ];
        $ok = $this->datosValidos($datos) && $guardarConfiguracion->ejecutar($datos);
        $respuesta = response()->json([
            'ok' => $ok,
            'mensaje' => $ok ? 'Configuracion comercial guardada.' : 'No se pudo guardar la configuracion comercial.',
            'configuracion' => $datos,
        ], $ok ? 200 : 422);

        return $respuesta;
    }

    public function ventas(Container $container): View
    {
        /** @var ObtenerConfiguracionFiscal $obtenerConfiguracionFiscal */
        $obtenerConfiguracionFiscal = $container->get(ObtenerConfiguracionFiscal::class);
        $configuracionFiscal = $obtenerConfiguracionFiscal->ejecutar();
        $formatoImpresion = new FormatoImpresionComprobante;
        $vista = view('configuracion.ventas', [
            'configuracion' => is_array($configuracionFiscal['empresa'] ?? null)
                ? $configuracionFiscal['empresa']
                : [],
            'formatosLogo' => $formatoImpresion->medidasDisponibles(),
        ]);

        return $vista;
    }

    public function guardarVentas(Request $request, Container $container): JsonResponse
    {
        /** @var ObtenerConfiguracionFiscal $obtenerConfiguracionFiscal */
        $obtenerConfiguracionFiscal = $container->get(ObtenerConfiguracionFiscal::class);
        /** @var GuardarArchivoConfiguracion $guardarArchivoConfiguracion */
        $guardarArchivoConfiguracion = $container->get(GuardarArchivoConfiguracion::class);
        /** @var GuardarConfiguracion $guardarConfiguracion */
        $guardarConfiguracion = $container->get(GuardarConfiguracion::class);
        $configuracionFiscal = $obtenerConfiguracionFiscal->ejecutar();
        $empresa = is_array($configuracionFiscal['empresa'] ?? null) ? $configuracionFiscal['empresa'] : [];
        $imagen = (string) ($empresa['logo_ticket'] ?? '');
        $errores = $this->validarConfiguracionVentas($request);

        if ($errores === []) {
            if ($request->boolean('eliminar_imagen')) {
                $imagen = '';
            } elseif ($request->hasFile('imagen_encabezado')) {
                $imagen = $guardarArchivoConfiguracion->ejecutar(
                    'imagen_encabezado',
                    $imagen,
                    'ventas_encabezado'
                );
            }

            $datos = $this->datosConfiguracionVentas($request, $imagen);
            $guardado = $guardarConfiguracion->ejecutar($datos);
            $respuesta = response()->json([
                'ok' => $guardado,
                'mensaje' => $guardado
                    ? 'Configuración de Ventas guardada correctamente.'
                    : 'No se pudo guardar la Configuración de Ventas.',
                'imagen_url' => $imagen !== '' ? route('configuracion.ventas.imagen').'?v='.time() : '',
            ], $guardado ? 200 : 422);
        } else {
            $respuesta = response()->json([
                'ok' => false,
                'mensaje' => 'Revisá los datos ingresados.',
                'errors' => $errores,
            ], 422);
        }

        return $respuesta;
    }

    public function imagenVentas(Container $container): Response
    {
        /** @var ObtenerConfiguracionFiscal $obtenerConfiguracionFiscal */
        $obtenerConfiguracionFiscal = $container->get(ObtenerConfiguracionFiscal::class);
        $configuracionFiscal = $obtenerConfiguracionFiscal->ejecutar();
        $empresa = is_array($configuracionFiscal['empresa'] ?? null) ? $configuracionFiscal['empresa'] : [];
        $rutaRelativa = trim((string) ($empresa['logo_ticket'] ?? ''));
        $raiz = realpath(base_path());
        $ruta = $rutaRelativa !== '' ? realpath(base_path($rutaRelativa)) : false;
        $valida = is_string($raiz)
            && is_string($ruta)
            && str_starts_with($ruta, $raiz)
            && is_file($ruta);
        $respuesta = $valida
            ? response()->file($ruta, ['Cache-Control' => 'no-store, max-age=0'])
            : response('Imagen no disponible.', 404);

        return $respuesta;
    }

    /**
     * @param  array<string, string>  $datos
     */
    private function datosValidos(array $datos): bool
    {
        $valido = in_array($datos['moneda_principal'], ['ARS', 'USD'], true)
            && (float) str_replace(',', '.', $datos['dolar_compra']) > 0
            && (float) str_replace(',', '.', $datos['dolar_venta']) > 0
            && (float) $datos['ventas_interes_predeterminado'] >= 0
            && in_array($datos['ventas_tipo_interes_predeterminado'], ['MENSUAL', 'TOTAL'], true)
            && (int) $datos['ventas_cuotas_maximas'] > 0
            && in_array((int) $datos['ventas_aviso_vencimiento_dias'], [0, 1, 3, 7, 15, 30], true);

        return $valido;
    }

    /**
     * @return array<string, string>
     */
    private function validarConfiguracionVentas(Request $request): array
    {
        $errores = [];
        $formatos = ['57', '58', '76', '80', '112', 'a4', 'a5', 'a6', 'carta', 'oficio'];
        $formato = (string) $request->input('formato_impresion', '80');
        $horarios = json_decode((string) $request->input('horario_comercial', '[]'), true);

        if (! in_array($formato, $formatos, true)) {
            $errores['formato_impresion'] = 'Seleccione un formato de impresión válido.';
        }

        if (! is_array($horarios)) {
            $errores['horario_comercial'] = 'La configuración de horarios no es válida.';
        }

        if ($request->hasFile('imagen_encabezado')) {
            $archivo = $request->file('imagen_encabezado');
            $imagenValida = $archivo !== null
                && $archivo->isValid()
                && in_array(strtolower((string) $archivo->getClientOriginalExtension()), ['jpg', 'jpeg', 'png', 'webp'], true)
                && $archivo->getSize() <= 5 * 1024 * 1024;

            if (! $imagenValida) {
                $errores['imagen_encabezado'] = 'Seleccione una imagen JPG, PNG o WEBP de hasta 5 MB.';
            }
        }

        return $errores;
    }

    /**
     * @return array<string, string>
     */
    private function datosConfiguracionVentas(Request $request, string $imagen): array
    {
        $campos = [
            'nombre_comercio',
            'razon_social',
            'cuit',
            'ingresos_brutos',
            'direccion',
            'ciudad',
            'provincia',
            'codigo_postal',
            'telefono',
            'whatsapp',
            'email',
            'instagram',
            'facebook',
            'sitio_web',
        ];
        $datos = [
            'ventas_comprobante_horarios' => (string) $request->input('horario_comercial', '[]'),
            'ventas_comprobante_imagen' => $imagen,
            'ventas_comprobante_adaptar_monocromatica' => $request->boolean('adaptar_imagen_monocromatica') ? '1' : '0',
            'ventas_comprobante_formato' => (string) $request->input('formato_impresion', '80'),
            'ventas_comprobante_pie' => trim((string) $request->input('texto_ticket', '')),
            'ventas_comprobante_imprimir_horarios' => '1',
        ];

        foreach ($campos as $campo) {
            $datos['ventas_comprobante_'.$campo] = trim((string) $request->input($campo, ''));
            $datos['ventas_comprobante_imprimir_'.$campo] = $request->boolean('imprimir_'.$campo) ? '1' : '0';
        }

        return $datos;
    }
}
