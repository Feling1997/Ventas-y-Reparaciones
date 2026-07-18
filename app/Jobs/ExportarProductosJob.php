<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Support\Exportaciones\CsvExportacionWriter;
use App\Support\Jobs\EstadoJobStore;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\ListasPrecios\Application\ListarProductosParaExportar;

final class ExportarProductosJob
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(private readonly string $jobId, private readonly int $idListaPrecio = 0)
    {
    }

    public function handle(Container $container, EstadoJobStore $estado, CsvExportacionWriter $writer): void
    {
        try {
            $estado->actualizar($this->jobId, 'procesando', 30, 'Exportando productos.');
            /** @var ListarProductosParaExportar $listar */
            $listar = $container->get(ListarProductosParaExportar::class);
            $filas = array_map(
                static fn (array $producto): array => [
                    'id' => (int) ($producto['id'] ?? 0),
                    'codigo_barras' => (string) ($producto['cod_barras'] ?? ''),
                    'nombre' => (string) ($producto['nombre'] ?? ''),
                    'unidad' => (string) ($producto['unidad'] ?? ''),
                    'precio' => (float) ($producto['precio_lista'] ?? 0) > 0 ? (float) $producto['precio_lista'] : 'SIN PRECIO',
                ],
                array_slice($listar->ejecutar($this->idListaPrecio), 0, 20)
            );
            $archivo = $writer->escribir('exportaciones', 'productos', $filas);
            $estado->actualizar($this->jobId, 'completado', 100, 'Productos exportados.', $archivo);
        } catch (Throwable $exception) {
            $estado->actualizar($this->jobId, 'error', 100, $exception->getMessage());
        }
    }
}
