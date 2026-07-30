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
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use InvalidArgumentException;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Application\OrdenamientoListado;
use Ventas\Core\Domain\Servicios\FormatoImpresionComprobante;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Exportaciones\Application\GenerarCsvBalanzaSystel;
use Ventas\Exportaciones\Application\GenerarReporteExportacion;
use Ventas\Exportaciones\Domain\Servicios\GeneradorArchivoExcel;

final class ExportacionesController extends Controller
{
    public function __construct(private readonly EstadoJobStore $estadoJobStore) {}

    public function index(Request $request, Container $container): View
    {
        $this->prepararDirectorios();
        $ordenamiento = OrdenamientoListado::resolver(
            (string) $request->query('sort', 'fecha'),
            (string) $request->query('direction', 'desc'),
            ['fecha', 'usuario', 'tipo', 'formato', 'estado', 'archivo'],
            'fecha',
            'desc'
        );

        return view('exportaciones.index', [
            'catalogoReportes' => $this->catalogoReportes($container),
            'jobsIniciales' => $this->estadoJobStore->listar($ordenamiento['sort'], $ordenamiento['direction']),
            'sort' => $ordenamiento['sort'],
            'direction' => $ordenamiento['direction'],
        ]);
    }

    public function reporte(Request $request, string $reporte, Container $container): View|Response
    {
        $respuesta = response('El reporte solicitado no existe.', 404);

        try {
            /** @var GenerarReporteExportacion $generarReporte */
            $generarReporte = $container->get(GenerarReporteExportacion::class);
            /** @var ConfiguracionRepository $configuracionRepository */
            $configuracionRepository = $container->get(ConfiguracionRepository::class);
            /** @var FormatoImpresionComprobante $formatoImpresion */
            $formatoImpresion = $container->get(FormatoImpresionComprobante::class);
            $datosReporte = $generarReporte->ejecutar($reporte, $request->query());
            $configuracion = $configuracionRepository->obtenerFiscal();
            $empresa = is_array($configuracion['empresa'] ?? null) ? $configuracion['empresa'] : [];
            $orientacion = count($datosReporte['columnas']) > 6 ? 'landscape' : 'portrait';
            $datosVista = [
                'reporte' => $datosReporte,
                'empresa' => $empresa,
                'medidas' => $formatoImpresion->medidas('a4'),
                'paraPdf' => false,
                'orientacion' => $orientacion,
                'anchoReporte' => $orientacion === 'landscape' ? '277mm' : '190mm',
            ];

            if ($request->query('salida') === 'excel') {
                /** @var GeneradorArchivoExcel $generadorExcel */
                $generadorExcel = $container->get(GeneradorArchivoExcel::class);
                $archivo = $generadorExcel->generar($datosReporte, $empresa);
                $respuesta = response($archivo['contenido'], 200, [
                    'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'Content-Disposition' => 'attachment; filename="'.$archivo['nombre'].'"',
                    'Content-Length' => (string) strlen($archivo['contenido']),
                ]);
            } else {
                $respuesta = view('exportaciones.reporte', $datosVista);
            }
        } catch (InvalidArgumentException) {
            $respuesta = response('El reporte solicitado no existe.', 404);
        }

        return $respuesta;
    }

    public function balanzaSystel(Container $container): Response
    {
        /** @var GenerarCsvBalanzaSystel $generarCsv */
        $generarCsv = $container->get(GenerarCsvBalanzaSystel::class);
        $archivo = $generarCsv->ejecutar();
        $respuesta = response($archivo['contenido'], 200, [
            'Content-Type' => 'text/csv; charset=Windows-1252',
            'Content-Disposition' => 'attachment; filename="'.$archivo['nombre'].'"',
            'Content-Length' => (string) strlen($archivo['contenido']),
            'X-Productos-Exportados' => (string) $archivo['exportados'],
            'X-Productos-Excluidos' => (string) $archivo['excluidos'],
        ]);

        return $respuesta;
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
     * @return array<int, array<string, mixed>>
     */
    private function catalogoReportes(Container $container): array
    {
        /** @var GenerarReporteExportacion $generarReporte */
        $generarReporte = $container->get(GenerarReporteExportacion::class);
        $catalogo = $generarReporte->catalogo();

        return $catalogo;
    }
}
