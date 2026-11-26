<?php

declare(strict_types=1);

namespace App\Http\Controllers\Configuracion;

use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Monedas\Application\ActualizarMoneda;
use Ventas\Monedas\Application\CambiarMonedaPrincipal;
use Ventas\Monedas\Application\CrearMoneda;
use Ventas\Monedas\Application\ListarMonedas;
use Ventas\Monedas\Application\ObtenerCatalogoMonedas;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Excepciones\MonedaNoEncontrada;

final class MonedasController extends Controller
{
    public function index(Container $container): View
    {
        /** @var ListarMonedas $listarMonedas */
        $listarMonedas = $container->get(ListarMonedas::class);
        $monedas = array_map(
            fn (Moneda $moneda): array => $this->datosRespuesta($moneda),
            $listarMonedas->ejecutar()
        );
        /** @var ObtenerCatalogoMonedas $obtenerCatalogoMonedas */
        $obtenerCatalogoMonedas = $container->get(ObtenerCatalogoMonedas::class);
        $catalogo = $obtenerCatalogoMonedas->ejecutar();
        $resultado = view('configuracion.monedas', [
            'monedas' => $monedas,
            'catalogoMonedas' => $catalogo['monedas'],
        ]);

        return $resultado;
    }

    public function store(Request $request, Container $container): JsonResponse
    {
        $datos = $this->validar($request);
        /** @var CrearMoneda $crearMoneda */
        $crearMoneda = $container->get(CrearMoneda::class);
        $moneda = $crearMoneda->ejecutar($datos);
        $resultado = response()->json([
            'mensaje' => 'Moneda creada correctamente.',
            'moneda' => $this->datosRespuesta($moneda),
        ], 201);

        return $resultado;
    }

    public function update(Request $request, int $moneda, Container $container): JsonResponse
    {
        $datos = $this->validar($request, $moneda);

        try {
            if ((bool) $datos['es_base']) {
                /** @var CambiarMonedaPrincipal $cambiarMonedaPrincipal */
                $cambiarMonedaPrincipal = $container->get(CambiarMonedaPrincipal::class);
                $monedas = $cambiarMonedaPrincipal->ejecutar($moneda, $datos);
                $resultado = response()->json([
                    'mensaje' => 'La moneda principal fue actualizada. Los costos y precios actuales fueron convertidos correctamente.',
                    'monedas' => $this->monedasRespuesta($monedas),
                ]);
            } else {
                /** @var ActualizarMoneda $actualizarMoneda */
                $actualizarMoneda = $container->get(ActualizarMoneda::class);
                $actualizada = $actualizarMoneda->ejecutar($moneda, $datos);
                $resultado = response()->json([
                    'mensaje' => 'Moneda actualizada correctamente.',
                    'moneda' => $this->datosRespuesta($actualizada),
                ]);
            }
        } catch (DomainException $excepcion) {
            $estado = $excepcion instanceof MonedaNoEncontrada ? 404 : 422;
            $resultado = response()->json([
                'mensaje' => $excepcion->getMessage(),
                'errors' => ['moneda' => [$excepcion->getMessage()]],
            ], $estado);
        } catch (Throwable $excepcion) {
            Log::error('monedas.actualizacion_fallida', [
                'moneda_id' => $moneda,
                'usuario_id' => $request->user()?->getAuthIdentifier(),
                'excepcion' => $excepcion::class,
            ]);
            $mensaje = 'No fue posible actualizar la moneda. No se modificó ningún importe.';
            $resultado = response()->json([
                'mensaje' => $mensaje,
                'errors' => ['moneda' => [$mensaje]],
            ], 500);
        }

        return $resultado;
    }

    /** @return array<string, bool|int|string> */
    private function validar(Request $request, ?int $id = null): array
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:60'],
            'codigo' => [
                'required',
                'string',
                'size:3',
                Rule::unique('monedas', 'codigo')->ignore($id),
            ],
            'simbolo' => ['required', 'string', 'max:10'],
            'decimales' => ['required', 'integer', 'between:0,8'],
            'separador_decimal' => ['required', 'string', 'size:1', 'different:separador_miles'],
            'separador_miles' => ['required', 'string', 'size:1', 'different:separador_decimal'],
            'posicion_simbolo' => ['required', Rule::in(['antes', 'despues'])],
            'valor_conversion' => [
                'required',
                function (string $atributo, mixed $valor, \Closure $fallar): void {
                    $texto = str_replace(',', '.', trim((string) $valor));
                    $valido = preg_match('/^\d{1,35}(?:\.\d{1,3})?$/D', $texto) === 1
                        && bccomp($texto, '0', 30) === 1;

                    if (! $valido) {
                        $fallar('El valor de conversión debe ser un decimal positivo con hasta 3 decimales.');
                    }
                },
            ],
            'activa' => ['nullable', 'boolean'],
            'es_base' => ['nullable', 'boolean'],
        ]);
        $datos['nombre'] = trim((string) $datos['nombre']);
        $datos['codigo'] = strtoupper(trim((string) $datos['codigo']));
        $datos['simbolo'] = trim((string) $datos['simbolo']);
        $datos['decimales'] = (int) $datos['decimales'];
        $datos['separador_decimal'] = (string) $datos['separador_decimal'];
        $datos['separador_miles'] = (string) $datos['separador_miles'];
        $datos['posicion_simbolo'] = (string) $datos['posicion_simbolo'];
        $datos['valor_conversion'] = str_replace(',', '.', trim((string) $datos['valor_conversion']));
        $datos['activa'] = $request->boolean('activa');
        $datos['es_base'] = $request->boolean('es_base');

        return $datos;
    }

    /** @return array<string, bool|int|string|null> */
    private function datosRespuesta(Moneda $moneda): array
    {
        $resultado = [
            'id' => $moneda->id(),
            'nombre' => $moneda->nombre(),
            'codigo' => $moneda->codigo(),
            'simbolo' => $moneda->simbolo(),
            'decimales' => $moneda->decimales(),
            'separador_decimal' => $moneda->separadorDecimal(),
            'separador_miles' => $moneda->separadorMiles(),
            'posicion_simbolo' => $moneda->posicionSimbolo(),
            'valor_conversion' => $moneda->valorConversion(),
            'activa' => $moneda->activa(),
            'es_base' => $moneda->esBase(),
        ];

        return $resultado;
    }

    /**
     * @param Moneda[] $monedas
     * @return array<int, array<string, bool|int|string|null>>
     */
    private function monedasRespuesta(array $monedas): array
    {
        $resultado = array_map(
            fn (Moneda $moneda): array => $this->datosRespuesta($moneda),
            $monedas
        );

        return $resultado;
    }
}
