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
use Ventas\Productos\Domain\Repositorios\RecalculoPreciosMonedaRepository;
use Ventas\Productos\Infrastructure\LaravelRecalculoPreciosMonedaRepository;

final class EloquentMonedaRepository implements MonedaRepository
{
    private readonly CalculadorCambioBaseMonetaria $calculadorCambioBase;

    private readonly RecalculoPreciosMonedaRepository $recalculoPrecios;

    public function __construct(
        ?CalculadorCambioBaseMonetaria $calculadorCambioBase = null,
        ?RecalculoPreciosMonedaRepository $recalculoPrecios = null
    ) {
        $this->calculadorCambioBase = $calculadorCambioBase
            ?? new CalculadorCambioBaseMonetaria;
        $this->recalculoPrecios = $recalculoPrecios
            ?? new LaravelRecalculoPreciosMonedaRepository($this->calculadorCambioBase);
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

            $this->recalculoPrecios->recalcularPorCotizacion(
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
                $conteos = $this->recalculoPrecios->convertirAPrincipal($divisor);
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
