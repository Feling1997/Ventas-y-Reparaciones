<?php

declare(strict_types=1);

namespace App\Http\Controllers\Clientes;

use App\Http\Controllers\Controller;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;
use Ventas\Clientes\Application\ActualizarCliente;
use Ventas\Clientes\Application\BuscarClientePorId;
use Ventas\Clientes\Application\BuscarClientes;
use Ventas\Clientes\Application\CrearCliente;
use Ventas\Clientes\Application\EliminarCliente;
use Ventas\Clientes\Application\ListarClientes;
use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;

final class ClientesController extends Controller
{
    public function index(Container $container): View
    {
        /** @var ListarClientes $listar */
        $listar = $container->get(ListarClientes::class);
        $clientes = array_map(
            static fn (Cliente $cliente): array => $cliente->comoArray(),
            $listar->ejecutar()
        );
        $vista = view('clientes.index', [
            'clientesIniciales' => $clientes,
            'listasPrecios' => $this->listasPrecios($container),
        ]);

        return $vista;
    }

    public function buscar(Request $request, Container $container): JsonResponse
    {
        /** @var BuscarClientes $buscar */
        $buscar = $container->get(BuscarClientes::class);
        $clientes = array_map(
            static fn (Cliente $cliente): array => $cliente->comoArray(),
            $buscar->ejecutar(trim((string) $request->query('q', '')), 50)
        );
        $respuesta = response()->json(['data' => $clientes]);

        return $respuesta;
    }

    public function mostrar(int $id, Container $container): JsonResponse
    {
        /** @var BuscarClientePorId $buscar */
        $buscar = $container->get(BuscarClientePorId::class);
        $cliente = $buscar->ejecutar($id);
        $respuesta = response()->json(
            ['cliente' => $cliente?->comoArray()],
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

        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('Ingresá un email válido.');
        }

        $cliente = new Cliente(
            id: $id,
            nombre: $this->requerido($request, 'nombre', 'El nombre es obligatorio.'),
            numeroDocumento: $this->requerido($request, 'numero_documento', 'El número de documento es obligatorio.'),
            tipoDocumento: (string) $request->input('tipo_documento', 'DNI'),
            condicionIva: trim((string) $request->input('condicion_iva', 'Consumidor Final')),
            email: $email,
            telefono: $this->requerido($request, 'telefono', 'El teléfono es obligatorio.'),
            direccion: $this->requerido($request, 'direccion', 'La dirección es obligatoria.'),
            idListaPrecio: $this->idListaPrecio($request),
            apellido: $this->requerido($request, 'apellido', 'El apellido es obligatorio.'),
            razonSocial: trim((string) $request->input('razon_social', '')),
            celular: $this->requerido($request, 'celular', 'El celular es obligatorio.'),
            ciudad: $this->requerido($request, 'ciudad', 'La ciudad es obligatoria.'),
            provincia: $this->requerido($request, 'provincia', 'La provincia es obligatoria.'),
            codigoPostal: $this->requerido($request, 'codigo_postal', 'El código postal es obligatorio.'),
            observaciones: trim((string) $request->input('observaciones', '')),
            condicionComercial: $this->requerido($request, 'condicion_comercial', 'La condición comercial es obligatoria.'),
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

    private function idListaPrecio(Request $request): int
    {
        $id = (int) $request->input('id_lista_precio', 0);

        if ($id < 1) {
            throw new InvalidArgumentException('Seleccioná una lista de precios.');
        }

        return $id;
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
