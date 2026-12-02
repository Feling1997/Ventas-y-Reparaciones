<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\UI;

use Closure;
use Throwable;
use Ventas\Contactos\Application\ActualizarContacto;
use Ventas\Contactos\Application\CrearContacto;
use Ventas\Contactos\Domain\Repositorios\ContactoRepository;
use Ventas\Reparaciones\Application\ActualizarEquipo;
use Ventas\Reparaciones\Application\ActualizarReparacion;
use Ventas\Reparaciones\Application\AgregarEquipo;
use Ventas\Reparaciones\Application\AutocompletarContactosReparacion;
use Ventas\Reparaciones\Application\BuscarEquipo;
use Ventas\Reparaciones\Application\BuscarReparacion;
use Ventas\Reparaciones\Application\CrearReparacion;
use Ventas\Reparaciones\Application\GuardarConfiguracionReparaciones;
use Ventas\Reparaciones\Application\ListarEquipos;
use Ventas\Reparaciones\Application\ListarEstadosReparacion;
use Ventas\Reparaciones\Application\ListarReparaciones;
use Ventas\Reparaciones\Application\ObtenerConfiguracionReparaciones;
use Ventas\Reparaciones\Application\ObtenerResumenReparaciones;
use Ventas\Reparaciones\Application\OcultarContactoSugerenciaReparacion;
use Ventas\Reparaciones\Application\RegistrarAuditoriaReparacion;

/**
 * Lógica de las pantallas de Reparaciones (UI-023), pasada sin cambios de reglas desde ReparacionesController.
 * Recibe arreglos (no Request) y devuelve arreglos con ok y mensaje; cada operación queda auditada como antes.
 */
final class ReparacionesPantalla
{
    public const POR_PAGINA = 20;

    public const LIMITE_SUGERENCIAS = 30;

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function listar(array $filtros, int $pagina, int $porPagina = self::POR_PAGINA): array
    {
        /** @var array<string, mixed> $resultado */
        $resultado = $this->auditar('buscar', static fn (): array => app(ListarReparaciones::class)->ejecutar($filtros, max(1, $pagina), $porPagina));

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<int, string>
     */
    public function clientesEnOrden(array $filtros): array
    {
        $clientes = app(ListarReparaciones::class)->clientesEnOrden($filtros);

        return $clientes;
    }

    /**
     * @param  array<string, mixed>  $filtros
     * @return array<string, mixed>
     */
    public function resumen(array $filtros): array
    {
        $resumen = app(ObtenerResumenReparaciones::class)->ejecutar($filtros);

        return $resumen;
    }

    /** @return array<int, array<string, mixed>> */
    public function estados(): array
    {
        $estados = app(ListarEstadosReparacion::class)->ejecutar();

        return $estados;
    }

    /** @return array<string, mixed>|null */
    public function buscar(int $id): ?array
    {
        $reparacion = app(BuscarReparacion::class)->ejecutar($id);

        return $reparacion;
    }

    /** @return array<int, array<string, mixed>> */
    public function historial(int $contactoId): array
    {
        $reparaciones = [];
        $pagina = 1;
        $ultima = 1;

        while ($contactoId > 0 && $pagina <= $ultima && $pagina <= 10) {
            $resultado = $this->listar(['contacto_id' => $contactoId], $pagina);
            $reparaciones = array_merge($reparaciones, (array) ($resultado['data'] ?? []));
            $ultima = (int) ($resultado['pagination']['last_page'] ?? 1);
            $pagina++;
        }

        return $reparaciones;
    }

    /** @return array<int, array<string, mixed>> */
    public function contactos(string $texto): array
    {
        /** @var array<int, array<string, mixed>> $contactos */
        $contactos = $this->auditar('buscar_contacto', static fn (): array => app(AutocompletarContactosReparacion::class)->ejecutar(trim($texto)));

        return array_slice($contactos, 0, self::LIMITE_SUGERENCIAS);
    }

    /** @return array{ok: bool, mensaje: string} */
    public function ocultarContacto(int $id): array
    {
        /** @var array{ok: bool, mensaje: string} $resultado */
        $resultado = $this->auditar('ocultar_sugerencia_contacto', static fn (): array => app(OcultarContactoSugerenciaReparacion::class)->ejecutar($id));

        return $resultado;
    }

    /** @return array<int, array<string, mixed>> */
    public function sugerenciasEquipos(string $texto): array
    {
        /** @var array<int, array<string, mixed>> $equipos */
        $equipos = $this->auditar('buscar_equipo', static fn (): array => app(ListarEquipos::class)->ejecutar(self::LIMITE_SUGERENCIAS, trim($texto)));

        return $equipos;
    }

    /** @return array<int, array<string, mixed>> */
    public function equipos(string $buscar, string $sort, string $direction): array
    {
        /** @var array<int, array<string, mixed>> $equipos */
        $equipos = $this->auditar('buscar_equipo', static fn (): array => app(ListarEquipos::class)->ejecutar(0, trim($buscar), $sort, $direction));

        return $equipos;
    }

    /** @return array<string, mixed>|null */
    public function equipo(int $id): ?array
    {
        $equipo = app(BuscarEquipo::class)->ejecutar($id);

        return $equipo;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array<string, mixed>
     */
    public function guardarEquipo(?int $id, array $datos): array
    {
        $datos = array_intersect_key($datos, array_flip(['contacto_id', 'tipo', 'marca', 'modelo', 'serie', 'observaciones']));
        $errores = (int) ($datos['contacto_id'] ?? 0) > 0 ? [] : ['contacto_id' => 'ID contacto es obligatorio.'];
        $resultado = ['ok' => false, 'mensaje' => 'Complete los campos obligatorios.', 'errors' => $errores];

        if ($errores === []) {
            $resultado = $id === null
                ? $this->auditar('buscar_equipo', static fn (): array => app(AgregarEquipo::class)->ejecutar($datos))
                : app(ActualizarEquipo::class)->ejecutar($id, $datos);
            $resultado['mensaje'] = $resultado['ok'] === true ? 'Equipo guardado.' : 'No se pudo guardar el equipo.';
        }

        return $resultado;
    }

    /**
     * Alta (id null) o edición de una reparación: resuelve el contacto y el equipo como antes.
     *
     * @param  array<string, mixed>  $formulario
     * @return array<string, mixed>
     */
    public function guardar(?int $id, array $formulario): array
    {
        $accion = $id === null ? 'crear_reparacion' : 'editar_reparacion';

        /** @var array<string, mixed> $resultado */
        $resultado = $this->auditar($accion, function () use ($id, $formulario): array {
            $datos = $this->datosFormulario($formulario);
            $errores = $this->erroresFormulario($datos);
            $contacto = $errores === [] ? $this->resolverContacto($datos) : ['ok' => false, 'id' => null];
            $resultado = $errores === [] ? ['ok' => false, 'mensaje' => 'Ingrese los datos del cliente.']
                : ['ok' => false, 'mensaje' => 'Complete los campos obligatorios.', 'errors' => $errores];

            if ($contacto['ok'] === true) {
                $equipo = $this->resolverEquipo($datos, (int) $contacto['id']);

                if ($equipo['ok'] === true) {
                    $datos['contacto_id'] = $contacto['id'];
                    $datos['equipo_id'] = $equipo['id'];
                    $resultado = $id === null
                        ? app(CrearReparacion::class)->ejecutar($datos)
                        : app(ActualizarReparacion::class)->ejecutar($id, $datos);
                    $resultado['contacto_id'] = $contacto['id'];
                    $resultado['equipo_id'] = $equipo['id'];
                }
            }

            if ($resultado['ok'] === true) {
                $resultado['mensaje'] = 'Reparación guardada correctamente.';
            } elseif (! isset($resultado['mensaje'])) {
                $resultado['mensaje'] = 'No se pudo guardar la reparación.';
            }

            return $resultado;
        }, $id);

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $entrega  fecha_entrega, hora_entrega, precio, garantia y observaciones_finales
     * @return array<string, mixed>
     */
    public function entregar(int $id, array $entrega): array
    {
        /** @var array<string, mixed> $resultado */
        $resultado = $this->auditar('entregar_reparacion', function () use ($id, $entrega): array {
            $errores = $this->erroresEntrega($entrega);
            $reparacion = $errores === [] ? $this->buscar($id) : null;
            $estadoId = null;
            $resultado = $errores === []
                ? ['ok' => false, 'mensaje' => 'No se pudo entregar la reparacion.']
                : ['ok' => false, 'mensaje' => 'Complete los campos obligatorios de la entrega.', 'errors' => $errores];

            if ($errores === []) {
                foreach ($this->estados() as $estado) {
                    if (($estado['nombre'] ?? '') === 'ENTREGADO') {
                        $estadoId = (int) $estado['id'];
                    }
                }
            }

            if ($reparacion !== null && $estadoId !== null) {
                $observaciones = $this->observacionesEntrega(
                    (string) ($reparacion['observaciones'] ?? ''),
                    (string) ($entrega['observaciones_finales'] ?? '')
                );
                $resultado = app(ActualizarReparacion::class)->ejecutar($id, [
                    'estado_id' => $estadoId,
                    'fecha_entrega' => $this->fechaEntrega($entrega),
                    'precio' => (float) ($entrega['precio'] ?? 0),
                    'garantia' => trim((string) ($entrega['garantia'] ?? '')),
                    'observaciones' => $observaciones,
                ]);
                $resultado['mensaje'] = $resultado['ok'] === true ? 'Reparacion entregada.' : 'No se pudo entregar la reparacion.';
            }

            return $resultado;
        }, $id);

        return $resultado;
    }

    /** @return array<string, mixed> */
    public function eliminar(int $id): array
    {
        /** @var array<string, mixed> $resultado */
        $resultado = $this->auditar('eliminar_reparacion', static function () use ($id): array {
            $resultado = app(ActualizarReparacion::class)->ejecutar($id, ['activo' => false]);
            $resultado['mensaje'] = $resultado['ok'] === true ? 'Reparacion eliminada correctamente.' : 'No se pudo eliminar la reparacion.';

            return $resultado;
        }, $id);

        return $resultado;
    }

    /** @return array<string, string> */
    public function configuracion(): array
    {
        $configuracion = app(ObtenerConfiguracionReparaciones::class)->ejecutar();

        return $configuracion;
    }

    /**
     * @param  array<string, mixed>  $datos  claves de la configuración, imagen_encabezado_archivo y eliminar_imagen
     * @return array<string, mixed>
     */
    public function guardarConfiguracion(array $datos): array
    {
        $datos['modo_encabezado'] = 'datos';

        /** @var array<string, mixed> $resultado */
        $resultado = $this->auditar('configuracion', static fn (): array => app(GuardarConfiguracionReparaciones::class)->ejecutar($datos));

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $formulario
     * @return array<string, mixed>
     */
    private function datosFormulario(array $formulario): array
    {
        $campos = [
            'contacto_id', 'equipo_id', 'cliente_nombre_completo', 'cliente_nombre', 'cliente_apellido', 'cliente_telefono',
            'pin_telefono', 'equipo_marca', 'equipo_modelo', 'equipo_accesorios', 'problema', 'diagnostico', 'garantia',
            'precio', 'entrega_parcial', 'observaciones', 'estado_id', 'fecha_ingreso',
        ];
        $datos = array_intersect_key($formulario, array_flip($campos));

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
                $errores[$campo] = $etiqueta . ' es obligatorio.';
            }
        }

        return $errores;
    }

    /**
     * @param  array<string, mixed>  $datos
     * @return array{ok: bool, id: int|null}
     */
    private function resolverContacto(array $datos): array
    {
        $contactos = app(ContactoRepository::class);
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
                $nombreCandidato = $this->normalizarNombreContacto($candidato->nombre() . ' ' . $candidato->apellido());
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
            $contactoActualizado = app(ActualizarContacto::class)->ejecutar($contacto->id(), $datosContacto);

            if ($contactoActualizado !== null) {
                $contacto = $contactoActualizado;
            }
        }

        if ($contacto === null && $nombres['nombre'] !== '') {
            $contacto = app(CrearContacto::class)->ejecutar($datosContacto);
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
    private function resolverEquipo(array $datos, int $contactoId): array
    {
        $equipoId = (int) ($datos['equipo_id'] ?? 0);
        $marca = trim((string) ($datos['equipo_marca'] ?? ''));
        $modelo = trim((string) ($datos['equipo_modelo'] ?? ''));
        $equipoSeleccionado = $equipoId > 0 ? app(BuscarEquipo::class)->ejecutar($equipoId) : null;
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
            $equipoCoincidente = app(ListarEquipos::class)->buscarCoincidente($contactoId, $marca, $modelo);
            $equipoId = (int) ($equipoCoincidente['id'] ?? 0);
        }

        if ($equipoId > 0) {
            $resultado = app(ActualizarEquipo::class)->ejecutar($equipoId, $datosEquipo);
            $resultado['id'] = $equipoId;
        } else {
            $resultado = app(AgregarEquipo::class)->ejecutar($datosEquipo);
        }

        return $resultado;
    }

    /** @return array{nombre: string, apellido: string|null} */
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
     * @param  array<string, mixed>  $entrega
     * @return array<string, string>
     */
    private function erroresEntrega(array $entrega): array
    {
        $errores = [];
        $obligatorios = [
            'fecha_entrega' => 'Fecha de entrega',
            'hora_entrega' => 'Hora de entrega',
            'precio' => 'Precio final',
            'garantia' => 'Garantia',
        ];

        foreach ($obligatorios as $campo => $etiqueta) {
            if (trim((string) ($entrega[$campo] ?? '')) === '') {
                $errores[$campo] = $etiqueta . ' es obligatorio.';
            }
        }

        if (! isset($errores['precio']) && (! is_numeric($entrega['precio'] ?? null) || (float) $entrega['precio'] < 0)) {
            $errores['precio'] = 'Precio final debe ser un importe valido.';
        }

        return $errores;
    }

    /** @param array<string, mixed> $entrega */
    private function fechaEntrega(array $entrega): string
    {
        $fecha = trim((string) ($entrega['fecha_entrega'] ?? date('Y-m-d')));
        $hora = trim((string) ($entrega['hora_entrega'] ?? date('H:i')));
        $fechaEntrega = $fecha . ' ' . $hora . ':00';

        return $fechaEntrega;
    }

    private function observacionesEntrega(string $actuales, string $finales): ?string
    {
        $partes = array_values(array_filter([
            trim($actuales),
            trim($finales) !== '' ? 'Entrega: ' . trim($finales) : '',
        ], static fn (string $texto): bool => $texto !== ''));
        $observaciones = $partes !== [] ? implode(PHP_EOL, $partes) : null;

        return $observaciones;
    }

    /** Ejecuta la operación y la registra en la auditoría de Reparaciones, como hacía el controlador. */
    private function auditar(string $accion, Closure $operacion, ?int $reparacionId = null): mixed
    {
        $inicio = microtime(true);
        $resultado = 'ok';
        $severidad = 'bajo';
        $mensaje = null;

        try {
            $respuesta = $operacion();
        } catch (Throwable $exception) {
            $this->registrarAuditoria($accion, $inicio, 'exception', 'critico', $exception->getMessage(), $reparacionId);
            throw $exception;
        }

        if (is_array($respuesta) && ($respuesta['ok'] ?? true) === false) {
            $resultado = 'error';
            $severidad = 'medio';
            $mensaje = (string) ($respuesta['mensaje'] ?? 'Operación rechazada');
        }

        $id = $reparacionId ?? (is_array($respuesta) && isset($respuesta['id']) && $accion === 'crear_reparacion' ? (int) $respuesta['id'] : null);
        $this->registrarAuditoria($accion, $inicio, $resultado, $severidad, $mensaje, $id);

        return $respuesta;
    }

    private function registrarAuditoria(string $accion, float $inicio, string $resultado, string $severidad, ?string $mensaje, ?int $reparacionId): void
    {
        try {
            app(RegistrarAuditoriaReparacion::class)->ejecutar([
                'accion' => $accion,
                'usuario' => auth()->id(),
                'reparacion_id' => $reparacionId,
                'tiempo_ms' => (int) round((microtime(true) - $inicio) * 1000),
                'resultado' => $resultado,
                'severidad' => $severidad,
                'mensaje' => $mensaje,
            ]);
        } catch (Throwable $error) {
            report($error);
        }
    }
}
