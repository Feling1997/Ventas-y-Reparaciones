<?php

declare(strict_types=1);

namespace App\Http\Controllers\Reparaciones;

use App\Http\Controllers\Controller;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Contactos\Application\ActualizarContacto;
use Ventas\Core\Contactos\Application\CrearContacto;
use Ventas\Core\Contactos\Domain\Repositorios\ContactoRepository;
use Ventas\Reparaciones\Application\ActualizarEquipo;
use Ventas\Reparaciones\Application\ActualizarReparacion;
use Ventas\Reparaciones\Application\AdaptarImagenMonocromaticaReparaciones;
use Ventas\Reparaciones\Application\AgregarAdjunto;
use Ventas\Reparaciones\Application\AgregarEquipo;
use Ventas\Reparaciones\Application\AutocompletarContactosReparacion;
use Ventas\Reparaciones\Application\BuscarEquipo;
use Ventas\Reparaciones\Application\BuscarReparacion;
use Ventas\Reparaciones\Application\CrearReparacion;
use Ventas\Reparaciones\Application\EliminarAdjunto;
use Ventas\Reparaciones\Application\GenerarTicketReparacion;
use Ventas\Reparaciones\Application\GuardarConfiguracionReparaciones;
use Ventas\Reparaciones\Application\ListarAdjuntos;
use Ventas\Reparaciones\Application\ListarEquipos;
use Ventas\Reparaciones\Application\ListarEstadosReparacion;
use Ventas\Reparaciones\Application\ListarReparaciones;
use Ventas\Reparaciones\Application\ObtenerConfiguracionReparaciones;
use Ventas\Reparaciones\Application\ObtenerImagenConfiguracionReparaciones;
use Ventas\Reparaciones\Application\ObtenerMetricasReparaciones;
use Ventas\Reparaciones\Application\ObtenerResumenReparaciones;
use Ventas\Reparaciones\Application\ObtenerSaludReparaciones;
use Ventas\Reparaciones\Application\OcultarContactoSugerenciaReparacion;
use Ventas\Reparaciones\Application\RegistrarAuditoriaReparacion;

final class ReparacionesController extends Controller
{
    public function index(Request $request, ObtenerConfiguracionReparaciones $obtenerConfiguracion): View
    {
        $configuracion = $obtenerConfiguracion->ejecutar();
        $ordenamiento = OrdenamientoListado::resolver(
            (string) $request->query('sort', 'ingreso'),
            (string) $request->query('direction', 'desc'),
            ['cliente', 'equipo', 'estado', 'ingreso', 'precio'],
            'ingreso',
            'desc'
        );

        return view('reparaciones.index', [
            'formatoTicket' => $configuracion['formato_impresion'] ?? '80',
            'sort' => $ordenamiento['sort'],
            'direction' => $ordenamiento['direction'],
        ]);
    }

    public function buscar(Request $request, ListarReparaciones $listarReparaciones): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('buscar', function () use ($request, $listarReparaciones): JsonResponse {
            $resultados = $listarReparaciones->ejecutar($request->only([
                'q',
                'estado',
                'activo',
                'fecha_desde',
                'fecha_hasta',
                'contacto_id',
                'sort',
                'direction',
            ]), max(1, (int) $request->query('page', 1)), 20);

            return response()->json($resultados);
        });

        return $respuesta;
    }

    public function resumen(Request $request, ObtenerResumenReparaciones $obtenerResumen): JsonResponse
    {
        $resumen = $obtenerResumen->ejecutar($request->only([
            'q',
            'estado',
            'activo',
            'fecha_desde',
            'fecha_hasta',
            'contacto_id',
        ]));

        return response()->json($resumen);
    }

    public function configuracion(ObtenerConfiguracionReparaciones $obtenerConfiguracion): View
    {
        $configuracion = $obtenerConfiguracion->ejecutar();

        return view('reparaciones.configuracion', ['configuracion' => $configuracion]);
    }

    public function guardarConfiguracion(Request $request, GuardarConfiguracionReparaciones $guardarConfiguracion): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('configuracion', function () use ($request, $guardarConfiguracion): JsonResponse {
            $resultado = $guardarConfiguracion->ejecutar($this->datosConfiguracion($request));
            $estado = $resultado['ok'] === true ? 200 : 422;

            return response()->json($resultado, $estado);
        });

        return $respuesta;
    }

    public function imagenConfiguracion(Request $request, ObtenerImagenConfiguracionReparaciones $obtenerImagen, AdaptarImagenMonocromaticaReparaciones $adaptarImagen): \Illuminate\Http\Response
    {
        $imagen = $obtenerImagen->ejecutar();

        if ($imagen['encontrada'] && $request->boolean('monocromatica')) {
            $adaptada = $adaptarImagen->ejecutar($imagen['contenido'], $imagen['mime']);
            $imagen['contenido'] = $adaptada['contenido'];
            $imagen['mime'] = $adaptada['mime'];
        }

        $estado = $imagen['encontrada'] ? 200 : 404;
        $contenido = $imagen['encontrada'] ? $imagen['contenido'] : '';
        $encabezados = $imagen['encontrada']
            ? ['Content-Type' => $imagen['mime'], 'Cache-Control' => 'no-store, max-age=0']
            : [];

        return response($contenido, $estado, $encabezados);
    }

    public function contactos(Request $request, AutocompletarContactosReparacion $autocompletar): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('buscar_contacto', function () use ($request, $autocompletar): JsonResponse {
            $contactos = $autocompletar->ejecutar(trim((string) $request->query('q', '')));

            return response()->json($contactos);
        });

        return $respuesta;
    }

    public function ocultarContacto(int $id, OcultarContactoSugerenciaReparacion $ocultarContacto): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('ocultar_sugerencia_contacto', function () use ($id, $ocultarContacto): JsonResponse {
            $resultado = $ocultarContacto->ejecutar($id);
            $estado = $resultado['ok'] === true ? 200 : 422;

            return response()->json($resultado, $estado);
        });

        return $respuesta;
    }

    public function estados(ListarEstadosReparacion $listarEstados): JsonResponse
    {
        $estados = $listarEstados->ejecutar();

        return response()->json($estados);
    }

    public function equipos(Request $request, BuscarEquipo $buscarEquipo, ListarEquipos $listarEquipos): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('buscar_equipo', function () use ($request, $buscarEquipo, $listarEquipos): JsonResponse {
            $id = (int) $request->query('id', 0);
            $equipo = $id > 0 ? $buscarEquipo->ejecutar($id) : null;
            $limite = $request->boolean('todos') ? 0 : 20;
            $equipos = $id > 0 ? [] : $listarEquipos->ejecutar(
                $limite,
                trim((string) $request->query('q', '')),
                (string) $request->query('sort', 'actualizado'),
                (string) $request->query('direction', 'desc')
            );

            return response()->json([
                'equipo' => $equipo,
                'data' => $equipos,
            ]);
        });

        return $respuesta;
    }

    public function storeEquipo(Request $request, AgregarEquipo $agregarEquipo): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('buscar_equipo', function () use ($request, $agregarEquipo): JsonResponse {
            $resultado = $agregarEquipo->ejecutar($request->only([
                'contacto_id',
                'tipo',
                'marca',
                'modelo',
                'serie',
                'observaciones',
            ]));

            return response()->json($resultado, $resultado['ok'] === true ? 201 : 422);
        });

        return $respuesta;
    }

    public function updateEquipo(int $id, Request $request, ActualizarEquipo $actualizarEquipo): JsonResponse
    {
        $resultado = $actualizarEquipo->ejecutar($id, $request->only([
            'contacto_id',
            'tipo',
            'marca',
            'modelo',
            'serie',
            'observaciones',
        ]));

        return response()->json($resultado, $resultado['ok'] === true ? 200 : 404);
    }

    public function mostrar(int $id, BuscarReparacion $buscarReparacion): JsonResponse
    {
        $reparacion = $buscarReparacion->ejecutar($id);
        $estado = $reparacion !== null ? 200 : 404;

        return response()->json([
            'reparacion' => $reparacion,
        ], $estado);
    }

    public function store(Request $request, CrearReparacion $crearReparacion, CrearContacto $crearContacto, ActualizarContacto $actualizarContacto, ContactoRepository $contactos, AgregarEquipo $agregarEquipo, ActualizarEquipo $actualizarEquipo, BuscarEquipo $buscarEquipo, ListarEquipos $listarEquipos): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('crear_reparacion', function () use ($request, $crearReparacion, $crearContacto, $actualizarContacto, $contactos, $agregarEquipo, $actualizarEquipo, $buscarEquipo, $listarEquipos): JsonResponse {
            $datos = $this->datosFormulario($request);
            $errores = $this->erroresFormulario($datos);
            $contacto = $errores === [] ? $this->resolverContacto($datos, $crearContacto, $actualizarContacto, $contactos) : ['ok' => false, 'id' => null];
            $resultado = $errores === [] ? ['ok' => false, 'mensaje' => 'Ingrese los datos del cliente.']
                : ['ok' => false, 'mensaje' => 'Complete los campos obligatorios.', 'errors' => $errores];

            if ($contacto['ok'] === true) {
                $equipo = $this->resolverEquipo($datos, (int) $contacto['id'], $agregarEquipo, $actualizarEquipo, $buscarEquipo, $listarEquipos);

                if ($equipo['ok'] === true) {
                    $datos['contacto_id'] = $contacto['id'];
                    $datos['equipo_id'] = $equipo['id'];
                    $resultado = $crearReparacion->ejecutar($datos);

                    if ($resultado['ok'] === true) {
                        $resultado['contacto_id'] = $contacto['id'];
                        $resultado['equipo_id'] = $equipo['id'];
                    }
                }
            }

            return response()->json($resultado, $resultado['ok'] === true ? 201 : 422);
        });

        return $respuesta;
    }

    public function update(int $id, Request $request, ActualizarReparacion $actualizarReparacion, CrearContacto $crearContacto, ActualizarContacto $actualizarContacto, ContactoRepository $contactos, AgregarEquipo $agregarEquipo, ActualizarEquipo $actualizarEquipo, BuscarEquipo $buscarEquipo, ListarEquipos $listarEquipos): JsonResponse
    {
        $accion = $request->has('estado_id') ? 'cambiar_estado' : 'editar_reparacion';
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar($accion, function () use ($id, $request, $actualizarReparacion, $crearContacto, $actualizarContacto, $contactos, $agregarEquipo, $actualizarEquipo, $buscarEquipo, $listarEquipos): JsonResponse {
            $datos = $this->datosFormulario($request);
            $errores = $this->erroresFormulario($datos);
            $contacto = $errores === [] ? $this->resolverContacto($datos, $crearContacto, $actualizarContacto, $contactos) : ['ok' => false, 'id' => null];
            $resultado = $errores === [] ? ['ok' => false, 'mensaje' => 'Ingrese los datos del cliente.']
                : ['ok' => false, 'mensaje' => 'Complete los campos obligatorios.', 'errors' => $errores];

            if ($contacto['ok'] === true) {
                $equipo = $this->resolverEquipo($datos, (int) $contacto['id'], $agregarEquipo, $actualizarEquipo, $buscarEquipo, $listarEquipos);

                if ($equipo['ok'] === true) {
                    $datos['contacto_id'] = $contacto['id'];
                    $datos['equipo_id'] = $equipo['id'];
                    $resultado = $actualizarReparacion->ejecutar($id, $datos);
                }
            }

            $estadoRespuesta = $resultado['ok'] === true ? 200 : (isset($resultado['mensaje']) ? 422 : 404);

            return response()->json($resultado, $estadoRespuesta);
        }, $id);

        return $respuesta;
    }

    public function entregar(int $id, Request $request, BuscarReparacion $buscarReparacion, ListarEstadosReparacion $listarEstados, ActualizarReparacion $actualizarReparacion): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('entregar_reparacion', function () use ($id, $request, $buscarReparacion, $listarEstados, $actualizarReparacion): JsonResponse {
            $errores = $this->erroresEntrega($request);
            $reparacion = $errores === [] ? $buscarReparacion->ejecutar($id) : null;
            $estadoId = null;
            $resultado = $errores === []
                ? ['ok' => false, 'mensaje' => 'No se pudo entregar la reparacion.']
                : ['ok' => false, 'mensaje' => 'Complete los campos obligatorios de la entrega.', 'errors' => $errores];

            if ($errores === []) {
                foreach ($listarEstados->ejecutar() as $estado) {
                    if (($estado['nombre'] ?? '') === 'ENTREGADO') {
                        $estadoId = (int) $estado['id'];
                    }
                }
            }

            if ($reparacion !== null && $estadoId !== null) {
                $observaciones = $this->observacionesEntrega(
                    (string) ($reparacion['observaciones'] ?? ''),
                    (string) $request->input('observaciones_finales', '')
                );
                $resultado = $actualizarReparacion->ejecutar($id, [
                    'estado_id' => $estadoId,
                    'fecha_entrega' => $this->fechaEntrega($request),
                    'precio' => (float) $request->input('precio', 0),
                    'garantia' => trim((string) $request->input('garantia', '')),
                    'observaciones' => $observaciones,
                ]);
                $resultado['mensaje'] = $resultado['ok'] === true ? 'Reparacion entregada.' : 'No se pudo entregar la reparacion.';
            }

            return response()->json($resultado, $resultado['ok'] === true ? 200 : 422);
        }, $id);

        return $respuesta;
    }

    public function destroy(int $id, ActualizarReparacion $actualizarReparacion): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('eliminar_reparacion', function () use ($id, $actualizarReparacion): JsonResponse {
            $resultado = $actualizarReparacion->ejecutar($id, ['activo' => false]);
            $resultado['mensaje'] = $resultado['ok'] === true ? 'Reparacion eliminada correctamente.' : 'No se pudo eliminar la reparacion.';

            return response()->json($resultado, $resultado['ok'] === true ? 200 : 404);
        }, $id);

        return $respuesta;
    }

    public function adjuntos(int $id, ListarAdjuntos $listarAdjuntos): JsonResponse
    {
        $adjuntos = $listarAdjuntos->ejecutar($id);

        return response()->json(['data' => $adjuntos]);
    }

    public function storeAdjunto(int $id, Request $request, AgregarAdjunto $agregarAdjunto): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('agregar_adjunto', function () use ($id, $request, $agregarAdjunto): JsonResponse {
            $resultado = $agregarAdjunto->ejecutar([
                'reparacion_id' => $id,
                'archivo' => $request->file('archivo'),
            ]);

            return response()->json($resultado, $resultado['ok'] === true ? 201 : 422);
        }, $id);

        return $respuesta;
    }

    public function destroyAdjunto(int $id, EliminarAdjunto $eliminarAdjunto): JsonResponse
    {
        /** @var JsonResponse $respuesta */
        $respuesta = $this->auditar('eliminar_adjunto', function () use ($id, $eliminarAdjunto): JsonResponse {
            $resultado = $eliminarAdjunto->ejecutar($id);

            return response()->json($resultado, $resultado['ok'] === true ? 200 : 404);
        });

        return $respuesta;
    }

    public function ticket(int $id, Request $request, GenerarTicketReparacion $generarTicket): \Illuminate\Http\Response
    {
        /** @var \Illuminate\Http\Response $respuesta */
        $respuesta = $this->auditar('ticket', function () use ($id, $request, $generarTicket): \Illuminate\Http\Response {
            $resultado = $generarTicket->ejecutar($id, $request->boolean('incluir_pin'));
            $estado = $resultado['ok'] === true ? 200 : 404;
            $html = (string) ($resultado['html'] ?? 'Ticket no encontrado');

            return response($html, $estado);
        }, $id);

        return $respuesta;
    }

    public function metricas(ObtenerMetricasReparaciones $obtenerMetricas): JsonResponse
    {
        $metricas = $obtenerMetricas->ejecutar();

        return response()->json($metricas);
    }

    public function salud(ObtenerSaludReparaciones $obtenerSalud): JsonResponse
    {
        $salud = $obtenerSalud->ejecutar();

        return response()->json($salud);
    }

    /**
     * @return array<string, mixed>
     */
    private function datosConfiguracion(Request $request): array
    {
        $datos = $request->only([
            'formato_impresion',
            'nombre_comercio',
            'razon_social',
            'cuit',
            'ingresos_brutos',
            'direccion_comercio',
            'ciudad',
            'provincia',
            'codigo_postal',
            'telefono_comercio',
            'whatsapp',
            'email',
            'instagram',
            'facebook',
            'sitio_web',
            'horario_comercial',
            'texto_ticket',
        ]);
        $indicadores = [
            'imprimir_nombre_comercio',
            'imprimir_razon_social',
            'imprimir_cuit',
            'imprimir_ingresos_brutos',
            'imprimir_direccion_comercio',
            'imprimir_ciudad',
            'imprimir_provincia',
            'imprimir_codigo_postal',
            'imprimir_telefono_comercio',
            'imprimir_whatsapp',
            'imprimir_email',
            'imprimir_instagram',
            'imprimir_facebook',
            'imprimir_sitio_web',
            'imprimir_horario_comercial',
        ];

        foreach ($indicadores as $indicador) {
            $datos[$indicador] = $request->boolean($indicador) ? '1' : '0';
        }

        $datos['modo_encabezado'] = 'datos';
        $datos['adaptar_imagen_monocromatica'] = $request->boolean('adaptar_imagen_monocromatica') ? '1' : '0';
        $datos['imagen_encabezado_archivo'] = $request->file('imagen_encabezado');
        $datos['eliminar_imagen'] = $request->boolean('eliminar_imagen') ? '1' : '0';

        return $datos;
    }

    /**
     * @return array<string, mixed>
     */
    private function datosFormulario(Request $request): array
    {
        $datos = $request->only([
            'contacto_id',
            'equipo_id',
            'cliente_nombre_completo',
            'cliente_nombre',
            'cliente_apellido',
            'cliente_telefono',
            'pin_telefono',

            'equipo_marca',
            'equipo_modelo',
            'equipo_accesorios',
            'problema',
            'diagnostico',
            'garantia',
            'precio',
            'entrega_parcial',
            'observaciones',
            'estado_id',
            'fecha_ingreso',
        ]);

        return $datos;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, string>
     */
    private function erroresFormulario(array $datos): array
    {
        $errores = [];
        $obligatorios = [
            'cliente_nombre_completo' => 'Nombre y apellido',
            'cliente_telefono' => 'Telefono',
            'equipo_marca' => 'Marca',
            'equipo_modelo' => 'Modelo',

            'precio' => 'Precio',
            'fecha_ingreso' => 'Fecha de ingreso',
        ];

        foreach ($obligatorios as $campo => $etiqueta) {
            if (trim((string) ($datos[$campo] ?? '')) === '') {
                $errores[$campo] = $etiqueta.' es obligatorio.';
            }
        }

        return $errores;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array{ok: bool, id: int|null}
     */
    private function resolverContacto(array $datos, CrearContacto $crearContacto, ActualizarContacto $actualizarContacto, ContactoRepository $contactos): array
    {
        $contactoId = (int) ($datos['contacto_id'] ?? 0);
        $telefono = trim((string) ($datos['cliente_telefono'] ?? ''));
        $nombreCompleto = trim((string) ($datos['cliente_nombre_completo'] ?? $datos['cliente_nombre'] ?? ''));
        $nombres = $this->separarNombreCompleto($nombreCompleto);
        $contacto = $contactoId > 0 ? $contactos->buscarPorId($contactoId) : null;

        if ($contacto === null && $telefono !== '') {
            $contacto = $contactos->buscarPorTelefono($telefono);
        }

        if ($contacto === null && $nombreCompleto !== '') {
            $nombreBuscado = $this->normalizarNombreContacto($nombreCompleto);
            $fechaContacto = '';
            $idContacto = 0;

            foreach ($contactos->autocompletar($nombreCompleto) as $candidato) {
                $nombreCandidato = $this->normalizarNombreContacto($candidato->nombre().' '.$candidato->apellido());
                $fechaCandidato = $candidato->actualizadoEn() ?? $candidato->creadoEn() ?? '';
                $idCandidato = (int) ($candidato->id() ?? 0);
                $masReciente = $fechaCandidato > $fechaContacto || ($fechaCandidato === $fechaContacto && $idCandidato > $idContacto);

                if ($nombreCandidato === $nombreBuscado && $masReciente) {
                    $contacto = $candidato;
                    $fechaContacto = $fechaCandidato;
                    $idContacto = $idCandidato;
                }
            }
        }

        $datosContacto = [
            'nombre' => $nombres['nombre'],
            'apellido' => $nombres['apellido'],
            'telefono' => $telefono !== '' ? $telefono : null,

            'activo' => true,
        ];

        if ($contacto !== null && $contacto->id() !== null && $nombres['nombre'] !== '') {
            $contactoActualizado = $actualizarContacto->ejecutar($contacto->id(), $datosContacto);

            if ($contactoActualizado !== null) {
                $contacto = $contactoActualizado;
            }
        }

        if ($contacto === null && $nombres['nombre'] !== '') {
            $contacto = $crearContacto->ejecutar($datosContacto);
        }

        $resultado = [
            'ok' => $contacto !== null && $contacto->id() !== null,
            'id' => $contacto?->id(),
        ];

        return $resultado;
    }

    private function normalizarNombreContacto(string $nombre): string
    {
        $normalizado = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $nombre)));

        return $normalizado;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    private function resolverEquipo(array $datos, int $contactoId, AgregarEquipo $agregarEquipo, ActualizarEquipo $actualizarEquipo, BuscarEquipo $buscarEquipo, ListarEquipos $listarEquipos): array
    {
        $equipoId = (int) ($datos['equipo_id'] ?? 0);
        $marca = trim((string) ($datos['equipo_marca'] ?? ''));
        $modelo = trim((string) ($datos['equipo_modelo'] ?? ''));
        $equipoSeleccionado = $equipoId > 0 ? $buscarEquipo->ejecutar($equipoId) : null;
        $datosEquipo = [
            'contacto_id' => $contactoId,
            'tipo' => 'Equipo',
            'marca' => $marca,
            'modelo' => $modelo,
            'serie' => null,
            'observaciones' => $datos['equipo_accesorios'] ?? null,
        ];

        if ($equipoSeleccionado === null || (int) ($equipoSeleccionado['contacto_id'] ?? 0) !== $contactoId) {
            $equipoId = 0;
        }

        if ($equipoId === 0) {
            $equipoCoincidente = $listarEquipos->buscarCoincidente($contactoId, $marca, $modelo);
            $equipoId = (int) ($equipoCoincidente['id'] ?? 0);
        }

        if ($equipoId > 0) {
            $resultado = $actualizarEquipo->ejecutar($equipoId, $datosEquipo);
            $resultado['id'] = $equipoId;
        } else {
            $resultado = $agregarEquipo->ejecutar($datosEquipo);
        }

        return $resultado;
    }

    /**
     * @return array{nombre: string, apellido: string|null}
     */
    private function separarNombreCompleto(string $nombreCompleto): array
    {
        $partes = preg_split('/\s+/', trim($nombreCompleto)) ?: [];
        $apellido = count($partes) > 1 ? array_pop($partes) : null;
        $nombre = trim(implode(' ', $partes));

        if ($nombre === '' && $apellido !== null) {
            $nombre = $apellido;
            $apellido = null;
        }

        return ['nombre' => $nombre, 'apellido' => $apellido];
    }

    /**
     * @return array<string, string>
     */
    private function erroresEntrega(Request $request): array
    {
        $errores = [];
        $obligatorios = [
            'fecha_entrega' => 'Fecha de entrega',
            'hora_entrega' => 'Hora de entrega',
            'precio' => 'Precio final',
            'garantia' => 'Garantia',
        ];

        foreach ($obligatorios as $campo => $etiqueta) {
            if (trim((string) $request->input($campo, '')) === '') {
                $errores[$campo] = $etiqueta.' es obligatorio.';
            }
        }

        if (! isset($errores['precio']) && (! is_numeric($request->input('precio')) || (float) $request->input('precio') < 0)) {
            $errores['precio'] = 'Precio final debe ser un importe valido.';
        }

        return $errores;
    }

    private function fechaEntrega(Request $request): string
    {
        $fecha = trim((string) $request->input('fecha_entrega', date('Y-m-d')));
        $hora = trim((string) $request->input('hora_entrega', date('H:i')));
        $fechaEntrega = $fecha.' '.$hora.':00';

        return $fechaEntrega;
    }

    private function observacionesEntrega(string $actuales, string $finales): ?string
    {
        $partes = array_values(array_filter([
            trim($actuales),
            trim($finales) !== '' ? 'Entrega: '.trim($finales) : '',
        ], static fn (string $texto): bool => $texto !== ''));
        $observaciones = $partes !== [] ? implode(PHP_EOL, $partes) : null;

        return $observaciones;
    }

    private function auditar(string $accion, Closure $operacion, ?int $reparacionId = null): mixed
    {
        $inicio = microtime(true);
        $respuesta = null;
        $resultado = 'ok';
        $severidad = 'bajo';
        $mensaje = null;

        try {
            $respuesta = $operacion();
            if ($respuesta instanceof Response && $respuesta->getStatusCode() >= 400) {
                $resultado = 'error';
                $severidad = $respuesta->getStatusCode() >= 500 ? 'critico' : 'medio';
                $mensaje = 'HTTP '.$respuesta->getStatusCode();
            }
        } catch (Throwable $exception) {
            $resultado = 'exception';
            $severidad = 'critico';
            $mensaje = $exception->getMessage();
            $this->registrarAuditoria($accion, $inicio, $resultado, $severidad, $mensaje, $reparacionId);
            throw $exception;
        }

        $this->registrarAuditoria($accion, $inicio, $resultado, $severidad, $mensaje, $this->reparacionIdRespuesta($respuesta, $reparacionId));

        return $respuesta;
    }

    private function registrarAuditoria(string $accion, float $inicio, string $resultado, string $severidad, ?string $mensaje, ?int $reparacionId): void
    {
        app(RegistrarAuditoriaReparacion::class)->ejecutar([
            'accion' => $accion,
            'usuario' => auth()->id(),
            'reparacion_id' => $reparacionId,
            'tiempo_ms' => (int) round((microtime(true) - $inicio) * 1000),
            'resultado' => $resultado,
            'severidad' => $severidad,
            'mensaje' => $mensaje,
        ]);
    }

    private function reparacionIdRespuesta(mixed $respuesta, ?int $predeterminado): ?int
    {
        $id = $predeterminado;

        if ($id === null && $respuesta instanceof JsonResponse) {
            $datos = json_decode((string) $respuesta->getContent(), true);
            if (is_array($datos) && isset($datos['id'])) {
                $id = (int) $datos['id'];
            }
        }

        return $id;
    }
}
