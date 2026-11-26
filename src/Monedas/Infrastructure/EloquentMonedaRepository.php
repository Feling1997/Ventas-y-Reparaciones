<?php

declare(strict_types=1);

namespace Ventas\Monedas\Infrastructure;

use App\Models\Moneda as ModeloMoneda;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Excepciones\ConsistenciaMonetariaInvalida;
use Ventas\Monedas\Domain\Excepciones\MonedaNoEncontrada;
use Ventas\Monedas\Domain\Excepciones\MonedaPrincipalInactiva;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\Domain\Servicios\CalculadorCambioBaseMonetaria;

final class EloquentMonedaRepository implements MonedaRepository
{
    private const TAMANO_LOTE = 200;

    private readonly CalculadorCambioBaseMonetaria $calculadorCambioBase;

    public function __construct(?CalculadorCambioBaseMonetaria $calculadorCambioBase = null)
    {
        $this->calculadorCambioBase = $calculadorCambioBase
            ?? new CalculadorCambioBaseMonetaria;
    }

    public function listar(): array
    {
        $resultado = ModeloMoneda::query()
            ->ordenadas()
            ->get()
            ->map(fn (ModeloMoneda $modelo): Moneda => $this->convertir($modelo))
            ->all();

        return $resultado;
    }

    public function buscarPorId(int $id): ?Moneda
    {
        $modelo = ModeloMoneda::query()->find($id);
        $resultado = $modelo instanceof ModeloMoneda ? $this->convertir($modelo) : null;

        return $resultado;
    }

    public function listarActivas(): array
    {
        $resultado = ModeloMoneda::query()
            ->where('activa', true)
            ->ordenadas()
            ->get()
            ->map(fn (ModeloMoneda $modelo): Moneda => $this->convertir($modelo))
            ->all();

        return $resultado;
    }

    public function buscarPorCodigo(string $codigo): ?Moneda
    {
        $modelo = ModeloMoneda::query()
            ->where('codigo', strtoupper(trim($codigo)))
            ->first();
        $resultado = $modelo instanceof ModeloMoneda ? $this->convertir($modelo) : null;

        return $resultado;
    }

    public function obtenerPrincipal(): ?Moneda
    {
        $modelo = ModeloMoneda::query()
            ->where('es_base', true)
            ->first();
        $resultado = $modelo instanceof ModeloMoneda ? $this->convertir($modelo) : null;

        return $resultado;
    }

    public function crear(array $datos): Moneda
    {
        $modelo = ModeloMoneda::query()->create($datos);
        $resultado = $this->convertir($modelo);

        return $resultado;
    }

    public function actualizar(int $id, array $datos): Moneda
    {
        $resultado = DB::transaction(function () use ($id, $datos): Moneda {
            $modelos = ModeloMoneda::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $modelo = $modelos->firstWhere('id', $id);

            if (! $modelo instanceof ModeloMoneda) {
                throw new MonedaNoEncontrada('La moneda solicitada no existe.');
            }

            $principal = $this->principalConsistente($modelos);
            $codigoAnterior = (string) $modelo->codigo;
            $valorNuevo = trim((string) (
                $datos['valor_conversion'] ?? $modelo->getRawOriginal('valor_conversion')
            ));

            $this->calculadorCambioBase->convertirEntreCotizaciones('1', $valorNuevo, '1');
            $modelo->fill($datos);
            $modelo->save();

            $this->recalcularCotizacionOperativa(
                $codigoAnterior,
                $valorNuevo,
                (string) $principal->getRawOriginal('valor_conversion')
            );

            $this->verificarConsistenciaFinal((int) $principal->getKey());
            $modeloActualizado = $modelo->fresh() ?? $modelo;

            return $this->convertir($modeloActualizado);
        });

        return $resultado;
    }

    private function principalConsistente(iterable $modelos): ModeloMoneda
    {
        $principales = collect($modelos)->filter(
            fn (ModeloMoneda $modelo): bool => (bool) $modelo->es_base
        );
        $principal = $principales->first();
        $consistente = $principales->count() === 1
            && $principal instanceof ModeloMoneda
            && (bool) $principal->activa
            && bccomp(
                (string) $principal->getRawOriginal('valor_conversion'),
                '1',
                CalculadorCambioBaseMonetaria::ESCALA
            ) === 0;

        if (! $consistente) {
            throw new ConsistenciaMonetariaInvalida(
                'El sistema debe tener exactamente una moneda principal activa con conversión 1.'
            );
        }

        return $principal;
    }

    private function recalcularCotizacionOperativa(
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

    public function cambiarPrincipal(int $id, array $datos): array
    {
        $operacion = DB::transaction(function () use ($id, $datos): array {
            $modelos = ModeloMoneda::query()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            $modeloElegido = $modelos->firstWhere('id', $id);

            if (! $modeloElegido instanceof ModeloMoneda) {
                throw new MonedaNoEncontrada('La moneda solicitada no existe.');
            }

            $principales = $modelos->filter(
                fn (ModeloMoneda $modelo): bool => (bool) $modelo->es_base
            );

            if ($principales->count() !== 1) {
                throw new ConsistenciaMonetariaInvalida(
                    'El sistema debe tener exactamente una moneda principal antes de realizar el cambio.'
                );
            }

            /** @var ModeloMoneda $principalActual */
            $principalActual = $principales->first();
            $valorPrincipalActual = (string) $principalActual->getRawOriginal('valor_conversion');
            $principalValida = (bool) $principalActual->activa
                && bccomp($valorPrincipalActual, '1', CalculadorCambioBaseMonetaria::ESCALA) === 0;

            if (! $principalValida) {
                throw new ConsistenciaMonetariaInvalida(
                    'La moneda principal actual debe estar activa y tener valor de conversión 1.'
                );
            }

            if (! (bool) $modeloElegido->activa || ! (bool) ($datos['activa'] ?? false)) {
                throw new MonedaPrincipalInactiva(
                    'La moneda debe estar activa antes de seleccionarla como moneda principal.'
                );
            }

            $divisor = (string) $modeloElegido->getRawOriginal('valor_conversion');
            $conteos = ['productos' => 0, 'precios_listas' => 0, 'stock' => 0];

            if (! (bool) $modeloElegido->es_base) {
                $this->calculadorCambioBase->convertir('1', $divisor);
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
                $this->recalcularCotizaciones($modelos, $id, $divisor);
            }

            $modeloElegido->fill($this->datosDescriptivos($datos, $modeloElegido));
            $modeloElegido->forceFill([
                'valor_conversion' => '1',
                'activa' => true,
                'es_base' => true,
            ]);
            $modeloElegido->save();
            $this->verificarConsistenciaFinal($id);
            $monedas = ModeloMoneda::query()
                ->ordenadas()
                ->get()
                ->map(fn (ModeloMoneda $modelo): Moneda => $this->convertir($modelo))
                ->all();

            return [
                'monedas' => $monedas,
                'principal_anterior' => (string) $principalActual->codigo,
                'principal_nueva' => (string) $modeloElegido->codigo,
                'cotizacion_usada' => $divisor,
                'conteos' => $conteos,
            ];
        });
        Log::info('monedas.principal_actualizada', [
            'principal_anterior' => $operacion['principal_anterior'],
            'principal_nueva' => $operacion['principal_nueva'],
            'cotizacion_usada' => $operacion['cotizacion_usada'],
            'usuario_id' => auth()->id(),
            'productos_convertidos' => $operacion['conteos']['productos'],
            'precios_listas_convertidos' => $operacion['conteos']['precios_listas'],
            'stocks_convertidos' => $operacion['conteos']['stock'],
        ]);
        $resultado = $operacion['monedas'];

        return $resultado;
    }

    private function recalcularCotizaciones(
        iterable $modelos,
        int $idPrincipal,
        string $divisor
    ): void {
        foreach ($modelos as $modelo) {
            $valorAnterior = (string) $modelo->getRawOriginal('valor_conversion');
            $nuevoValor = $this->calculadorCambioBase->convertir($valorAnterior, $divisor);
            $modelo->forceFill([
                'valor_conversion' => $nuevoValor,
                'es_base' => (int) $modelo->getKey() === $idPrincipal,
            ]);
            $modelo->save();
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

    private function verificarConsistenciaFinal(int $idPrincipal): void
    {
        $principales = ModeloMoneda::query()
            ->where('es_base', true)
            ->lockForUpdate()
            ->get();
        $principal = $principales->first();
        $consistente = $principales->count() === 1
            && $principal instanceof ModeloMoneda
            && (int) $principal->getKey() === $idPrincipal
            && (bool) $principal->activa
            && bccomp(
                (string) $principal->getRawOriginal('valor_conversion'),
                '1',
                CalculadorCambioBaseMonetaria::ESCALA
            ) === 0;

        if (! $consistente) {
            throw new ConsistenciaMonetariaInvalida(
                'No fue posible garantizar una única moneda principal activa.'
            );
        }
    }

    private function convertir(ModeloMoneda $modelo): Moneda
    {
        $resultado = new Moneda(
            (int) $modelo->getKey(),
            (string) $modelo->nombre,
            (string) $modelo->codigo,
            (string) $modelo->simbolo,
            (int) $modelo->decimales,
            (string) $modelo->separador_decimal,
            (string) $modelo->separador_miles,
            (string) $modelo->posicion_simbolo,
            (string) $modelo->getRawOriginal('valor_conversion'),
            (bool) $modelo->activa,
            (bool) $modelo->es_base
        );

        return $resultado;
    }

    /**
     * @param array<string, bool|int|string> $datos
     * @return array<string, string>
     */
    private function datosDescriptivos(array $datos, ModeloMoneda $modelo): array
    {
        $resultado = [
            'nombre' => (string) $datos['nombre'],
            'codigo' => (string) $datos['codigo'],
            'simbolo' => (string) $datos['simbolo'],
            'decimales' => (string) ($datos['decimales'] ?? $modelo->decimales),
            'separador_decimal' => (string) ($datos['separador_decimal'] ?? $modelo->separador_decimal),
            'separador_miles' => (string) ($datos['separador_miles'] ?? $modelo->separador_miles),
            'posicion_simbolo' => (string) ($datos['posicion_simbolo'] ?? $modelo->posicion_simbolo),
        ];

        return $resultado;
    }
}
