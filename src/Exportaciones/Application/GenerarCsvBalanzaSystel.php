<?php

declare(strict_types=1);

namespace Ventas\Exportaciones\Application;

use Ventas\Exportaciones\Domain\Repositorios\ReporteExportacionRepository;

final class GenerarCsvBalanzaSystel
{
    private const DIAS_VENCIMIENTO_PREDETERMINADOS = 180;

    private const LONGITUD_MAXIMA_PLU = 6;

    private const ENCABEZADOS = [
        'Categoria',
        'PLU',
        'Producto',
        'PLU',
        'Precio de venta x Kg',
        'Precio Fraccionado',
        'Unidad de Venta',
        'Vencimiento',
    ];

    public function __construct(private readonly ReporteExportacionRepository $repository) {}

    /**
     * @return array{contenido: string, nombre: string, exportados: int, excluidos: int, ejemplo: array<int, string>}
     */
    public function ejecutar(): array
    {
        $candidatos = $this->repository->productosBalanza();
        $filas = [];
        $excluidos = 0;

        foreach ($candidatos as $producto) {
            $fila = $this->mapearProducto($producto);

            if ($fila === null) {
                $excluidos++;
            } else {
                $filas[] = $fila;
            }
        }

        $contenidoUtf8 = $this->generarContenido($filas);
        $contenido = mb_convert_encoding($contenidoUtf8, 'Windows-1252', 'UTF-8');
        $resultado = [
            'contenido' => $contenido,
            'nombre' => 'balanza_systel_'.date('Y-m-d').'.csv',
            'exportados' => count($filas),
            'excluidos' => $excluidos,
            'ejemplo' => $filas[0] ?? [],
        ];

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $producto
     * @return array<int, string>|null
     */
    private function mapearProducto(array $producto): ?array
    {
        $plu = trim((string) ($producto['codigo'] ?? ''));
        $nombre = $this->limpiarTexto((string) ($producto['producto'] ?? ''));
        $precio = $this->normalizarPrecio((string) ($producto['precio'] ?? '0'));
        $activo = (int) ($producto['activo'] ?? 0) === 1;
        $pluValido = preg_match('/^\d{1,'.self::LONGITUD_MAXIMA_PLU.'}$/', $plu) === 1;
        $fila = null;

        if ($activo && $pluValido && $nombre !== '' && bccomp($precio, '0', 30) === 1) {
            $precioCsv = bcadd($precio, '0.005', 2);
            $fila = [
                trim((string) ($producto['categoria'] ?? '')),
                $plu,
                $nombre,
                $plu,
                $precioCsv,
                $precioCsv,
                $this->unidadVenta((string) ($producto['unidad'] ?? '')),
                (string) self::DIAS_VENCIMIENTO_PREDETERMINADOS,
            ];
        }

        return $fila;
    }

    private function normalizarPrecio(string $precio): string
    {
        $limpio = trim($precio);
        $normalizado = preg_match('/^-?\d+(?:\.\d+)?$/D', $limpio) === 1 ? $limpio : '0';

        return $normalizado;
    }

    /**
     * @param  array<int, array<int, string>>  $filas
     */
    private function generarContenido(array $filas): string
    {
        $salida = fopen('php://temp', 'r+');

        if ($salida === false) {
            throw new \RuntimeException('No fue posible preparar el CSV para la balanza.');
        }

        fwrite($salida, implode(';', self::ENCABEZADOS)."\r\n");

        foreach ($filas as $fila) {
            fputcsv($salida, $fila, ';', '"', '\\', "\r\n");
        }

        rewind($salida);
        $contenido = stream_get_contents($salida);
        fclose($salida);

        return (string) $contenido;
    }

    private function unidadVenta(string $unidad): string
    {
        $normalizada = mb_strtolower(trim($unidad));
        $unidades = ['u', 'un', 'unidad', 'unidades'];
        $resultado = in_array($normalizada, $unidades, true) ? 'Unidad' : $unidad;
        $resultado = trim($resultado) !== '' ? trim($resultado) : 'Unidad';

        return $resultado;
    }

    private function limpiarTexto(string $texto): string
    {
        $sinSaltos = preg_replace('/\R+/u', ' ', $texto);
        $sinEspacios = preg_replace('/\s{2,}/u', ' ', (string) $sinSaltos);
        $resultado = trim((string) $sinEspacios);

        return $resultado;
    }
}
