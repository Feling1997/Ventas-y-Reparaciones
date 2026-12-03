<?php

declare(strict_types=1);

namespace Ventas\Productos\Infrastructure;

use Illuminate\Support\Facades\DB;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;
use Ventas\Productos\Domain\Repositorios\RecalculoPreciosMonedaRepository;

/**
 * Recálculo de costos y precios de Catálogo por cotización (ARQ-005; antes dentro de
 * EloquentMonedaRepository). Usa la conexión de Laravel, la misma de la transacción de Monedas.
 */
final class LaravelRecalculoPreciosMonedaRepository implements RecalculoPreciosMonedaRepository
{
    private const TAMANO_LOTE = 200;

    public function __construct(private readonly CalculadorCambioBaseMonetaria $calculadorCambioBase)
    {
    }

    public function recalcularPorCotizacion(
        string $codigoMoneda,
        string $cotizacionOrigen,
        string $cotizacionPrincipal
    ): void {
        $this->recalcularStocksPorCotizacion(
            $codigoMoneda,
            $cotizacionOrigen,
            $cotizacionPrincipal
        );
        $this->recalcularProductosPorCotizacion($codigoMoneda);
        $this->recalcularListasPorCotizacion($codigoMoneda);
    }

    public function convertirAPrincipal(string $divisor): array
    {
        $conteos = ['productos' => 0, 'precios_listas' => 0, 'stock' => 0];
        $conteos['productos'] = $this->recalcularPorIdentificador(
            'productos',
            'id',
            'precio_final',
            $divisor
        );
        $conteos['precios_listas'] = $this->recalcularPreciosListas($divisor);
        $conteos['stock'] = $this->recalcularPorIdentificador(
            'stock',
            'id',
            'precio_costo',
            $divisor
        );

        return $conteos;
    }

    private function recalcularStocksPorCotizacion(
        string $codigoMoneda,
        string $cotizacionOrigen,
        string $cotizacionPrincipal
    ): void {
        $ultimoId = 0;
        $procesando = true;

        while ($procesando) {
            $filas = DB::table('stock')
                ->select(['id', 'costo_origen'])
                ->where('moneda_costo', $codigoMoneda)
                ->where('id', '>', $ultimoId)
                ->orderBy('id')
                ->limit(self::TAMANO_LOTE)
                ->lockForUpdate()
                ->get();
            $procesando = $filas->isNotEmpty();

            foreach ($filas as $fila) {
                $ultimoId = (int) $fila->id;
                $precioCosto = $this->calculadorCambioBase->convertirEntreCotizaciones(
                    (string) $fila->costo_origen,
                    $cotizacionOrigen,
                    $cotizacionPrincipal
                );
                DB::table('stock')
                    ->where('id', $ultimoId)
                    ->update(['precio_costo' => $precioCosto]);
            }
        }
    }

    private function recalcularProductosPorCotizacion(string $codigoMoneda): void
    {
        $ultimoId = 0;
        $procesando = true;

        while ($procesando) {
            $filas = DB::table('productos as p')
                ->join('stock as s', 's.id', '=', 'p.id_stock')
                ->select(['p.id', 'p.factor_conversion', 'p.ganancia', 's.precio_costo', 's.tipo_stock'])
                ->where('s.moneda_costo', $codigoMoneda)
                ->where('p.id', '>', $ultimoId)
                ->orderBy('p.id')
                ->limit(self::TAMANO_LOTE)
                ->lockForUpdate()
                ->get();
            $procesando = $filas->isNotEmpty();

            foreach ($filas as $fila) {
                $ultimoId = (int) $fila->id;
                $costoProducto = $this->calculadorCambioBase->calcularCostoProducto(
                    (string) $fila->precio_costo,
                    (string) $fila->factor_conversion,
                    (string) $fila->tipo_stock === 'general'
                );
                $precioFinal = $this->calculadorCambioBase->aplicarPorcentaje(
                    $costoProducto,
                    (string) $fila->ganancia
                );
                DB::table('productos')
                    ->where('id', $ultimoId)
                    ->update(['precio_final' => $precioFinal]);
            }
        }
    }

    private function recalcularListasPorCotizacion(string $codigoMoneda): void
    {
        $ultimoProducto = 0;
        $ultimaLista = 0;
        $procesando = true;

        while ($procesando) {
            $filas = DB::table('producto_precios as pp')
                ->join('productos as p', 'p.id', '=', 'pp.id_producto')
                ->join('stock as s', 's.id', '=', 'p.id_stock')
                ->select([
                    'pp.id_producto',
                    'pp.id_lista',
                    'pp.porcentaje',
                    'p.factor_conversion',
                    's.precio_costo',
                    's.tipo_stock',
                ])
                ->where('s.moneda_costo', $codigoMoneda)
                ->where(function ($consulta) use ($ultimoProducto, $ultimaLista): void {
                    $consulta->where('pp.id_producto', '>', $ultimoProducto)
                        ->orWhere(function ($subconsulta) use ($ultimoProducto, $ultimaLista): void {
                            $subconsulta->where('pp.id_producto', $ultimoProducto)
                                ->where('pp.id_lista', '>', $ultimaLista);
                        });
                })
                ->orderBy('pp.id_producto')
                ->orderBy('pp.id_lista')
                ->limit(self::TAMANO_LOTE)
                ->lockForUpdate()
                ->get();
            $procesando = $filas->isNotEmpty();

            foreach ($filas as $fila) {
                $ultimoProducto = (int) $fila->id_producto;
                $ultimaLista = (int) $fila->id_lista;
                $porcentaje = (string) $fila->porcentaje;
                $costoProducto = $this->calculadorCambioBase->calcularCostoProducto(
                    (string) $fila->precio_costo,
                    (string) $fila->factor_conversion,
                    (string) $fila->tipo_stock === 'general'
                );
                $precio = $this->calculadorCambioBase->aplicarPorcentaje(
                    $costoProducto,
                    $porcentaje
                );
                DB::table('producto_precios')
                    ->where('id_producto', $ultimoProducto)
                    ->where('id_lista', $ultimaLista)
                    ->update(['precio' => $precio]);
            }
        }
    }

    private function recalcularPorIdentificador(
        string $tabla,
        string $identificador,
        string $columnaImporte,
        string $divisor
    ): int {
        $ultimoId = 0;
        $procesando = true;
        $actualizados = 0;

        while ($procesando) {
            $filas = DB::table($tabla)
                ->select([$identificador, $columnaImporte])
                ->where($identificador, '>', $ultimoId)
                ->orderBy($identificador)
                ->limit(self::TAMANO_LOTE)
                ->lockForUpdate()
                ->get();
            $procesando = $filas->isNotEmpty();

            foreach ($filas as $fila) {
                $ultimoId = (int) $fila->{$identificador};
                $importeNuevo = $this->calculadorCambioBase->convertir(
                    (string) $fila->{$columnaImporte},
                    $divisor
                );
                DB::table($tabla)
                    ->where($identificador, $ultimoId)
                    ->update([$columnaImporte => $importeNuevo]);
                $actualizados++;
            }
        }

        return $actualizados;
    }

    private function recalcularPreciosListas(string $divisor): int
    {
        $ultimoProducto = 0;
        $ultimaLista = 0;
        $procesando = true;
        $actualizados = 0;

        while ($procesando) {
            $filas = DB::table('producto_precios')
                ->select(['id_producto', 'id_lista', 'precio'])
                ->where(function ($consulta) use ($ultimoProducto, $ultimaLista): void {
                    $consulta->where('id_producto', '>', $ultimoProducto)
                        ->orWhere(function ($subconsulta) use ($ultimoProducto, $ultimaLista): void {
                            $subconsulta->where('id_producto', $ultimoProducto)
                                ->where('id_lista', '>', $ultimaLista);
                        });
                })
                ->orderBy('id_producto')
                ->orderBy('id_lista')
                ->limit(self::TAMANO_LOTE)
                ->lockForUpdate()
                ->get();
            $procesando = $filas->isNotEmpty();

            foreach ($filas as $fila) {
                $ultimoProducto = (int) $fila->id_producto;
                $ultimaLista = (int) $fila->id_lista;
                $precioNuevo = $this->calculadorCambioBase->convertir(
                    (string) $fila->precio,
                    $divisor
                );
                DB::table('producto_precios')
                    ->where('id_producto', $ultimoProducto)
                    ->where('id_lista', $ultimaLista)
                    ->update(['precio' => $precioNuevo]);
                $actualizados++;
            }
        }

        return $actualizados;
    }
}
