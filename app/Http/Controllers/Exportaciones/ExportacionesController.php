<?php

declare(strict_types=1);

namespace App\Http\Controllers\Exportaciones;

use App\Http\Controllers\Controller;
use App\Jobs\ExportarClientesJob;
use App\Jobs\ExportarProductosJob;
use App\Jobs\ExportarStockJob;
use App\Jobs\ExportarVentasJob;
use App\Jobs\ImportarClientesJob;
use App\Jobs\ImportarProductosJob;
use App\Jobs\ImportarStockJob;
use App\Support\Jobs\EstadoJobStore;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\ListarListasPrecios;
use Ventas\ListasPrecios\Domain\Entidades\ListaPrecio;

final class ExportacionesController extends Controller
{
    public function __construct(private readonly EstadoJobStore $estadoJobStore)
    {
    }

    public function index(Container $container): View
    {
        $this->prepararDirectorios();

        return view('exportaciones.index', [
            'listasPrecios' => $this->listasPrecios($container),
        ]);
    }

    public function exportarProductos(Request $request): JsonResponse
    {
        $estado = $this->estadoJobStore->crear('exportar_productos');
        ExportarProductosJob::dispatch($estado['id'], (int) $request->input('id_lista_precio', 0));

        return response()->json($this->estadoJobStore->obtener($estado['id']));
    }

    public function exportarStock(): JsonResponse
    {
        $estado = $this->estadoJobStore->crear('exportar_stock');
        ExportarStockJob::dispatch($estado['id']);

        return response()->json($this->estadoJobStore->obtener($estado['id']));
    }

    public function exportarClientes(): JsonResponse
    {
        $estado = $this->estadoJobStore->crear('exportar_clientes');
        ExportarClientesJob::dispatch($estado['id']);

        return response()->json($this->estadoJobStore->obtener($estado['id']));
    }

    public function exportarVentas(): JsonResponse
    {
        $estado = $this->estadoJobStore->crear('exportar_ventas');
        ExportarVentasJob::dispatch($estado['id']);

        return response()->json($this->estadoJobStore->obtener($estado['id']));
    }

    public function importarProductos(): JsonResponse
    {
        $estado = $this->estadoJobStore->crear('importar_productos');
        ImportarProductosJob::dispatch($estado['id']);

        return response()->json($this->estadoJobStore->obtener($estado['id']));
    }

    public function importarStock(): JsonResponse
    {
        $estado = $this->estadoJobStore->crear('importar_stock');
        ImportarStockJob::dispatch($estado['id']);

        return response()->json($this->estadoJobStore->obtener($estado['id']));
    }

    public function importarClientes(): JsonResponse
    {
        $estado = $this->estadoJobStore->crear('importar_clientes');
        ImportarClientesJob::dispatch($estado['id']);

        return response()->json($this->estadoJobStore->obtener($estado['id']));
    }

    public function estadoJob(string $id): JsonResponse
    {
        return response()->json($this->estadoJobStore->obtener($id));
    }

    private function prepararDirectorios(): void
    {
        Storage::disk('local')->makeDirectory('exportaciones');
        Storage::disk('local')->makeDirectory('importaciones');
    }

    /**
     * @return array<int, array{id: int, nombre: string}>
     */
    private function listasPrecios(Container $container): array
    {
        /** @var ListarListasPrecios $listarListasPrecios */
        $listarListasPrecios = $container->get(ListarListasPrecios::class);
        $listas = [];

        foreach ($listarListasPrecios->ejecutar(true, 'nombre ASC') as $lista) {
            if ($lista instanceof ListaPrecio) {
                $listas[] = [
                    'id' => (int) $lista->id(),
                    'nombre' => $lista->nombre(),
                ];
            }
        }

        return $listas;
    }
}
