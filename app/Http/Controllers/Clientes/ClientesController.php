<?php

declare(strict_types=1);

namespace App\Http\Controllers\Clientes;

use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;
use Ventas\Clientes\Application\ActualizarCliente;
use Ventas\Clientes\Application\BuscarClientePorId;
use Ventas\Clientes\Application\BuscarClientes;
use Ventas\Clientes\Application\CrearCliente;
use Ventas\Clientes\Application\EliminarCliente;
use Ventas\Clientes\Application\ListarClientes;
use Ventas\Clientes\Application\PuedeEliminarCliente;
use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;

final class ClientesController extends Controller
{
    public function index(Request $request, Container $container): View|Response
    {
        $q = trim((string) $request->query('q', ''));
        $ordenamiento = $this->ordenamiento($request);
        $clientesDominio = $q === ''
            ? $container->get(ListarClientes::class)->ejecutar()
            : $container->get(BuscarClientes::class)->ejecutar($q, 100);
        $clientes = $this->clientesJson($clientesDominio, $container);
        $clientes = $this->ordenarClientes($clientes, $ordenamiento['sort'], $ordenamiento['direction']);
        $vista = view('clientes.index', [
            'clientesIniciales' => $clientes,
            'listasPrecios' => $this->listasPrecios($container),
            'q' => $q,
            'estado' => trim((string) $request->query('estado', '')),
            'sort' => $ordenamiento['sort'],
            'direction' => $ordenamiento['direction'],
        ]);

        $respuesta = $request->ajax()
            ? response($vista->fragment('listado'))
            : $vista;

        return $respuesta;
    }

    public function buscar(Request $request, Container $container): JsonResponse
    {
        /** @var BuscarClientes $buscar */
        $buscar = $container->get(BuscarClientes::class);
        $clientes = $this->clientesJson(
            $buscar->ejecutar(trim((string) $request->query('q', '')), 50),
            $container
        );
        $ordenamiento = $this->ordenamiento($request);
        $clientes = $this->ordenarClientes($clientes, $ordenamiento['sort'], $ordenamiento['direction']);
        $respuesta = response()->json(['data' => $clientes]);

        return $respuesta;
    }

    /**
     * @return array{sort: string, direction: string}
     */
    private function ordenamiento(Request $request): array
    {
        $ordenamiento = OrdenamientoListado::resolver(
            (string) $request->query('sort', 'cliente'),
            (string) $request->query('direction', 'asc'),
            ['cliente', 'documento', 'contacto', 'ubicacion', 'lista', 'condicion', 'estado'],
            'cliente',
            'asc'
        );

        return $ordenamiento;
    }

    /**
     * @param  array<int, array<string, mixed>>  $clientes
     * @return array<int, array<string, mixed>>
     */
    private function ordenarClientes(array $clientes, string $sort, string $direction): array
    {
        $columnas = [
            'cliente' => static fn (array $cliente): string => ((bool) ($cliente['es_sistema'] ?? false) ? '0 ' : '1 ').(string) ($cliente['nombre_completo'] ?? $cliente['razon_social'] ?? ''),
            'documento' => static fn (array $cliente): string => trim((string) ($cliente['tipo_documento'] ?? '').' '.(string) ($cliente['numero_documento'] ?? '')),
            'contacto' => static fn (array $cliente): string => trim((string) ($cliente['telefono'] ?? '').' '.(string) ($cliente['celular'] ?? '').' '.(string) ($cliente['email'] ?? '')),
            'ubicacion' => static fn (array $cliente): string => trim((string) ($cliente['direccion'] ?? '').' '.(string) ($cliente['ciudad'] ?? '').' '.(string) ($cliente['provincia'] ?? '')),
            'lista' => static fn (array $cliente): string => (string) ($cliente['lista_precio'] ?? 'Sin asignar'),
            'condicion' => static fn (array $cliente): string => (string) ($cliente['condicion_comercial'] ?? ''),
            'estado' => static fn (array $cliente): int => (bool) ($cliente['activo'] ?? false) ? 1 : 0,
        ];
        $ordenados = OrdenamientoListado::ordenar($clientes, $columnas, $sort, $direction);

        return $ordenados;
    }

    public function mostrar(int $id, Container $container): JsonResponse
    {
        /** @var BuscarClientePorId $buscar */
        $buscar = $container->get(BuscarClientePorId::class);
        $cliente = $buscar->ejecutar($id);
        $datos = $cliente?->comoArray();

        if (is_array($datos)) {
            /** @var PuedeEliminarCliente $puedeEliminarCliente */
            $puedeEliminarCliente = $container->get(PuedeEliminarCliente::class);
            $datos['puede_eliminar'] = ! (bool) ($datos['es_sistema'] ?? false)
                && $puedeEliminarCliente->ejecutar($id);
        }

        $respuesta = response()->json(
            ['cliente' => $datos],
            $cliente !== null ? 200 : 404
        );

        return $respuesta;
    }

    public function store(Request $request, Container $container): JsonResponse
    {
        $respuesta = $this->procesarGuardado($request, $container, null);

        return $respuesta;
    }

    public function update(int $id, Request $request, Container $container): JsonResponse
    {
        $respuesta = $this->procesarGuardado($request, $container, $id);

        return $respuesta;
    }

    public function destroy(int $id, Container $container): JsonResponse
    {
        $codigo = 200;
        $payload = ['ok' => true, 'mensaje' => 'Cliente eliminado.'];

        try {
            /** @var EliminarCliente $eliminar */
            $eliminar = $container->get(EliminarCliente::class);
            $eliminar->ejecutar($id);
        } catch (DomainException|InvalidArgumentException $exception) {
            $codigo = 409;
            $payload = ['ok' => false, 'mensaje' => $exception->getMessage()];
        } catch (Throwable) {
            $codigo = 500;
            $payload = ['ok' => false, 'mensaje' => 'No se pudo eliminar el cliente.'];
        }

        $respuesta = response()->json($payload, $codigo);

        return $respuesta;
    }

    /**
     * @param  Cliente[]  $clientes
     * @return array<int, array<string, mixed>>
     */
    private function clientesJson(array $clientes, Container $container): array
    {
        /** @var PuedeEliminarCliente $puedeEliminarCliente */
        $puedeEliminarCliente = $container->get(PuedeEliminarCliente::class);
        $datos = [];

        foreach ($clientes as $cliente) {
            $fila = $cliente->comoArray();
            $fila['puede_eliminar'] = ! $cliente->esSistema()
                && $puedeEliminarCliente->ejecutar((int) $cliente->id());
            $datos[] = $fila;
        }

        return $datos;
    }

    private function procesarGuardado(Request $request, Container $container, ?int $id): JsonResponse
    {
        $codigo = $id === null ? 201 : 200;
        $payload = [];

        try {
            $cliente = $this->crearEntidad($request, $id);

            if ($id === null) {
                /** @var CrearCliente $crear */
                $crear = $container->get(CrearCliente::class);
                $guardado = $crear->ejecutar($cliente);
            } else {
                /** @var ActualizarCliente $actualizar */
                $actualizar = $container->get(ActualizarCliente::class);
                $actualizar->ejecutar($cliente);
                /** @var BuscarClientePorId $buscar */
                $buscar = $container->get(BuscarClientePorId::class);
                $guardado = $buscar->ejecutar($id);
            }

            $payload = [
                'ok' => true,
                'mensaje' => $id === null ? 'Cliente creado.' : 'Cliente actualizado.',
                'cliente' => $guardado?->comoArray(),
            ];
        } catch (DomainException|InvalidArgumentException $exception) {
            $codigo = 422;
            $payload = ['ok' => false, 'mensaje' => $exception->getMessage()];
        } catch (Throwable) {
            $codigo = 500;
            $payload = ['ok' => false, 'mensaje' => 'No se pudo guardar el cliente.'];
        }

        $respuesta = response()->json($payload, $codigo);

        return $respuesta;
    }

    private function crearEntidad(Request $request, ?int $id): Cliente
    {
        $email = trim((string) $request->input('email', ''));

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Ingresá un email válido.');
        }

        $cliente = new Cliente(
            id: $id,
            nombre: $this->requerido($request, 'nombre', 'El nombre es obligatorio.'),
            numeroDocumento: $this->requerido($request, 'numero_documento', 'El número de documento es obligatorio.'),
            tipoDocumento: (string) $request->input('tipo_documento', 'DNI'),
            condicionIva: trim((string) $request->input('condicion_iva', 'Consumidor Final')),
            email: $email !== '' ? $email : null,
            telefono: $this->opcional($request, 'telefono'),
            direccion: $this->opcional($request, 'direccion'),
            idListaPrecio: $this->idListaPrecio($request),
            apellido: trim((string) $request->input('apellido', '')),
            razonSocial: $this->opcional($request, 'razon_social'),
            celular: $this->opcional($request, 'celular'),
            ciudad: $this->opcional($request, 'ciudad'),
            provincia: $this->opcional($request, 'provincia'),
            codigoPostal: $this->opcional($request, 'codigo_postal'),
            observaciones: $this->opcional($request, 'observaciones'),
            condicionComercial: trim((string) $request->input('condicion_comercial', 'Contado')),
            limiteCredito: (float) str_replace(',', '.', (string) $request->input('limite_credito', '0')),
            activo: ((int) $request->input('activo', 1)) === 1
        );

        return $cliente;
    }

    private function requerido(Request $request, string $campo, string $mensaje): string
    {
        $valor = trim((string) $request->input($campo, ''));

        if ($valor === '') {
            throw new InvalidArgumentException($mensaje);
        }

        return $valor;
    }

    private function opcional(Request $request, string $campo): ?string
    {
        $valor = trim((string) $request->input($campo, ''));
        $resultado = $valor !== '' ? $valor : null;

        return $resultado;
    }

    private function idListaPrecio(Request $request): ?int
    {
        $id = (int) $request->input('id_lista_precio', 0);
        $resultado = $id > 0 ? $id : null;

        return $resultado;
    }

    /**
     * @return array<int, array{id: int, nombre: string}>
     */
    private function listasPrecios(Container $container): array
    {
        /** @var ListarListasPrecios $listar */
        $listar = $container->get(ListarListasPrecios::class);
        $listas = [];

        foreach ($listar->ejecutar(true, 'nombre ASC') as $lista) {
            if ($lista instanceof ListaPrecio && $lista->id() !== null) {
                $listas[] = ['id' => $lista->id(), 'nombre' => $lista->nombre()];
            }
        }

        return $listas;
    }
}
