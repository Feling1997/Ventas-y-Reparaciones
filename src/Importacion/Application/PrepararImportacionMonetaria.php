<?php

declare(strict_types=1);

namespace Ventas\Importacion\Application;

use InvalidArgumentException;
use Ventas\Monedas\Application\ConversorMonedas;
use Ventas\Monedas\Application\ObtenerContextoMonedaPrincipal;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;

final class PrepararImportacionMonetaria
{
    public function __construct(
        private readonly MonedaRepository $monedaRepository,
        private readonly ObtenerContextoMonedaPrincipal $obtenerContextoMonedaPrincipal,
        private readonly ConversorMonedas $conversorMonedas
    ) {
    }

    public function ejecutar(array $resultado): array
    {
        $contextoPrincipal = $this->obtenerContextoMonedaPrincipal->ejecutar();
        $monedas = $this->monedasPorCodigo($this->monedaRepository->listar());
        $codigoPrincipal = $contextoPrincipal->codigo();
        $principal = $monedas[$codigoPrincipal] ?? null;

        if (! $principal instanceof Moneda || ! $principal->activa()) {
            throw new InvalidArgumentException('No existe una moneda principal activa configurada.');
        }

        foreach ($resultado['filas'] as $indice => $fila) {
            $resultado['filas'][$indice] = $this->prepararFila(
                $fila,
                $principal,
                $monedas,
                $resultado['errores']
            );

            if (array_key_exists($indice, $resultado['preview'])) {
                $resultado['preview'][$indice] = $resultado['filas'][$indice];
            }
        }

        $resultado['contexto_moneda_principal'] = $contextoPrincipal->aDatosPersistencia();
        $resultado['resumen']['errores'] = count($resultado['errores']);

        return $resultado;
    }

    /**
     * @param Moneda[] $monedas
     * @return array<string, Moneda>
     */
    private function monedasPorCodigo(array $monedas): array
    {
        $mapa = [];

        foreach ($monedas as $moneda) {
            $mapa[$moneda->codigo()] = $moneda;
        }

        return $mapa;
    }

    /**
     * @param array<string, Moneda> $monedas
     * @param array<int, array<string, mixed>> $errores
     * @return array<string, mixed>
     */
    private function prepararFila(array $fila, Moneda $principal, array $monedas, array &$errores): array
    {
        $codigoRecibido = strtoupper(trim((string) ($fila['moneda'] ?? '')));
        $codigoOrigen = $codigoRecibido !== '' ? $codigoRecibido : $principal->codigo();
        $origen = $monedas[$codigoOrigen] ?? null;

        if (! $origen instanceof Moneda) {
            $this->agregarErrorMoneda($errores, $fila, $codigoOrigen, 'inexistente');
            $fila = $this->marcarFilaInvalida($fila, 'Moneda inexistente');
        } elseif (! $origen->activa()) {
            $this->agregarErrorMoneda($errores, $fila, $codigoOrigen, 'inactiva');
            $fila = $this->marcarFilaInvalida($fila, 'Moneda inactiva');
        } else {
            foreach ($fila['precios'] as $indice => $precio) {
                $precioOrigen = (string) ($precio['precio'] ?? '0');
                $fila['precios'][$indice]['precio_origen'] = $precioOrigen;
                $fila['precios'][$indice]['moneda_origen'] = $origen->codigo();
                $fila['precios'][$indice]['moneda_principal'] = $principal->codigo();
                $fila['precios'][$indice]['precio'] = $this->conversorMonedas->convertirEntreMonedas(
                    $precioOrigen,
                    $origen,
                    $principal
                );
            }

            $fila['moneda_origen'] = $origen->codigo();
            $fila['moneda_principal'] = $principal->codigo();
        }

        return $fila;
    }

    /** @param array<int, array<string, mixed>> $errores */
    private function agregarErrorMoneda(array &$errores, array $fila, string $codigo, string $motivo): void
    {
        $numeroFila = (int) ($fila['fila'] ?? 0);
        $errores[] = [
            'fila' => $numeroFila,
            'campo' => 'moneda',
            'valor' => $codigo,
            'mensaje' => 'Fila '.$numeroFila.': moneda "'.$codigo.'" '.$motivo.'.',
        ];
    }

    /** @return array<string, mixed> */
    private function marcarFilaInvalida(array $fila, string $detalle): array
    {
        $fila['accion'] = 'Ignorar';
        $fila['accion_base'] = 'Ignorar';
        $fila['detalle'][] = $detalle;

        return $fila;
    }
}
