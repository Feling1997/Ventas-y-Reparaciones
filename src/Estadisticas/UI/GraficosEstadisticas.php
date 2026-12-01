<?php

declare(strict_types=1);

namespace Ventas\Estadisticas\UI;

/**
 * Prepara la geometría de los gráficos de Estadísticas (UI-020): líneas y áreas SVG, dona, barras, semana y horas.
 * Solo presentación: recibe lo que ya calculó ConsultarEstadisticas y no consulta nada.
 * Los gráficos se dibujan con SVG y clases de Tailwind, sin JavaScript.
 */
final class GraficosEstadisticas
{
    public const ANCHO = 600;

    public const ALTO = 180;

    /** Colores de series en orden; las clases quedan escritas completas para que Tailwind las genere. */
    public const COLORES = [
        ['hex' => '#0d6efd', 'trazo' => 'stroke-marca-600', 'relleno' => 'fill-marca-600', 'fondo' => 'bg-marca-600', 'texto' => 'text-marca-600'],
        ['hex' => '#059669', 'trazo' => 'stroke-exito-600', 'relleno' => 'fill-exito-600', 'fondo' => 'bg-exito-600', 'texto' => 'text-exito-800'],
        ['hex' => '#d97706', 'trazo' => 'stroke-advertencia-600', 'relleno' => 'fill-advertencia-600', 'fondo' => 'bg-advertencia-600', 'texto' => 'text-advertencia-800'],
        ['hex' => '#0284c7', 'trazo' => 'stroke-info-600', 'relleno' => 'fill-info-600', 'fondo' => 'bg-info-600', 'texto' => 'text-info-800'],
        ['hex' => '#dc2626', 'trazo' => 'stroke-peligro-600', 'relleno' => 'fill-peligro-600', 'fondo' => 'bg-peligro-600', 'texto' => 'text-peligro-700'],
        ['hex' => '#94a3b8', 'trazo' => 'stroke-slate-400', 'relleno' => 'fill-slate-400', 'fondo' => 'bg-slate-400', 'texto' => 'text-slate-600'],
    ];

    private const DIAS = [2 => 'Lun', 3 => 'Mar', 4 => 'Mié', 5 => 'Jue', 6 => 'Vie', 7 => 'Sáb', 1 => 'Dom'];

    private const NOMBRES_DIAS = ['Lunes' => 2, 'Martes' => 3, 'Miércoles' => 4, 'Jueves' => 5, 'Viernes' => 6, 'Sábado' => 7, 'Domingo' => 1];

    /**
     * Evolución: ventas por etiqueta (todas las monedas) como línea con área, y facturación por moneda como barras.
     *
     * @param array<int, array<string, mixed>> $filas
     * @return array{etiquetas: list<string>, ventas: list<int>, maximo: int, linea: string, area: string, puntos: list<array{x: float, y: float, valor: int, etiqueta: string}>, monedas: array<string, list<array{x: float, alto: float, texto: string, etiqueta: string}>>, anchoBarra: float, guias: list<array{y: float, valor: int}>}
     */
    public function evolucion(array $filas): array
    {
        $ventas = [];
        $facturacion = [];

        foreach ($filas as $fila) {
            $etiqueta = (string) ($fila['etiqueta'] ?? '');
            $codigo = (string) ($fila['moneda_codigo'] ?? '');
            $ventas[$etiqueta] = ($ventas[$etiqueta] ?? 0) + (int) ($fila['ventas'] ?? 0);
            $facturacion[$codigo][$etiqueta] = [
                'altura' => (int) ($fila['altura_facturacion'] ?? 0),
                'texto' => $codigo . ' · ' . (string) ($fila['facturacion_formateada'] ?? ''),
            ];
        }

        $etiquetas = array_keys($ventas);
        $valores = array_values($ventas);
        $serie = $this->serie($valores);
        $cantidad = max(1, count($etiquetas));
        $paso = self::ANCHO / $cantidad;
        $monedas = array_keys($facturacion);
        $anchoBarra = max(2.0, ($paso * 0.6) / max(1, count($monedas)));
        $barras = [];

        foreach ($monedas as $posicion => $codigo) {
            foreach ($etiquetas as $indice => $etiqueta) {
                if (isset($facturacion[$codigo][$etiqueta])) {
                    $alto = self::ALTO * $facturacion[$codigo][$etiqueta]['altura'] / 100;
                    $barras[$codigo][] = [
                        'x' => round($indice * $paso + $paso * 0.2 + $posicion * $anchoBarra, 2),
                        'alto' => round($alto, 2),
                        'texto' => $facturacion[$codigo][$etiqueta]['texto'],
                        'etiqueta' => (string) $etiqueta,
                    ];
                }
            }
        }

        $puntos = [];

        foreach ($serie['puntos'] as $indice => [$x, $y]) {
            $puntos[] = ['x' => $x, 'y' => $y, 'valor' => $valores[$indice], 'etiqueta' => (string) $etiquetas[$indice]];
        }

        $resultado = [
            'etiquetas' => array_map('strval', $etiquetas),
            'ventas' => $valores,
            'maximo' => $serie['maximo'],
            'linea' => $serie['linea'],
            'area' => $serie['area'],
            'puntos' => $puntos,
            'monedas' => $barras,
            'anchoBarra' => round($anchoBarra, 2),
            'guias' => $this->guias($serie['maximo']),
        ];

        return $resultado;
    }

    /**
     * Línea chica (tendencia) para una tarjeta.
     *
     * @param list<int> $valores
     */
    public function tendencia(array $valores): string
    {
        $linea = '';

        if (count($valores) > 1) {
            $maximo = max(1, max($valores));
            $paso = 100 / (count($valores) - 1);
            $puntos = [];

            foreach ($valores as $indice => $valor) {
                $puntos[] = round($indice * $paso, 2) . ',' . round(28 - (26 * $valor / $maximo), 2);
            }

            $linea = implode(' ', $puntos);
        }

        return $linea;
    }

    /**
     * Dona de participación. Cada segmento usa stroke-dasharray sobre una circunferencia de largo 100.
     *
     * @param list<array{etiqueta: string, porcentaje: float, detalle: string}> $partes
     * @return list<array{etiqueta: string, porcentaje: float, detalle: string, guion: string, desfase: float, color: array<string, string>}>
     */
    public function dona(array $partes): array
    {
        $segmentos = [];
        $acumulado = 0.0;

        foreach ($partes as $indice => $parte) {
            $porcentaje = max(0.0, min(100.0, (float) $parte['porcentaje']));
            $segmentos[] = $parte + [
                'guion' => round($porcentaje, 2) . ' ' . round(100 - $porcentaje, 2),
                'desfase' => round(25 - $acumulado, 2),
                'color' => self::COLORES[$indice % count(self::COLORES)],
            ];
            $acumulado += $porcentaje;
        }

        return $segmentos;
    }

    /**
     * Semana completa de lunes a domingo, con cero en los días sin ventas.
     *
     * @param array<int, array<string, mixed>> $dias
     * @return list<array{etiqueta: string, ventas: int, porcentaje: int}>
     */
    public function semana(array $dias): array
    {
        $porDia = array_fill_keys(array_keys(self::DIAS), 0);

        foreach ($dias as $dia) {
            $orden = self::NOMBRES_DIAS[(string) ($dia['etiqueta'] ?? '')] ?? (int) ($dia['orden'] ?? 0);

            if (isset($porDia[$orden])) {
                $porDia[$orden] += (int) ($dia['ventas'] ?? 0);
            }
        }

        $maximo = max(1, max($porDia));
        $semana = [];

        foreach (self::DIAS as $orden => $etiqueta) {
            $semana[] = ['etiqueta' => $etiqueta, 'ventas' => $porDia[$orden], 'porcentaje' => (int) round(100 * $porDia[$orden] / $maximo)];
        }

        return $semana;
    }

    /**
     * Las 24 horas del día, con cero en las horas sin ventas.
     *
     * @param array<int, array<string, mixed>> $horas
     * @return list<array{hora: int, ventas: int, porcentaje: int}>
     */
    public function horas(array $horas): array
    {
        $porHora = array_fill(0, 24, 0);

        foreach ($horas as $hora) {
            $indice = (int) ($hora['hora'] ?? -1);

            if ($indice >= 0 && $indice < 24) {
                $porHora[$indice] += (int) ($hora['ventas'] ?? 0);
            }
        }

        $maximo = max(1, max($porHora));
        $resultado = [];

        foreach ($porHora as $indice => $ventas) {
            $resultado[] = ['hora' => $indice, 'ventas' => $ventas, 'porcentaje' => (int) round(100 * $ventas / $maximo)];
        }

        return $resultado;
    }

    /**
     * Porcentaje de cada valor respecto del mayor (para barras horizontales).
     *
     * @param list<float|int|string> $valores
     * @return list<int>
     */
    public function proporciones(array $valores): array
    {
        $numeros = array_map(static fn ($valor): float => (float) $valor, $valores);
        $maximo = $numeros === [] ? 0.0 : max($numeros);
        $resultado = [];

        foreach ($numeros as $numero) {
            $resultado[] = $maximo > 0 && $numero > 0 ? max(2, (int) round(100 * $numero / $maximo)) : 0;
        }

        return $resultado;
    }

    /**
     * Dos series suavizadas (período actual y anterior) con áreas, guías del eje y puntos para los avisos al pasar el mouse.
     *
     * @param array<int, array<string, mixed>> $comparacion filas con etiqueta, actual y anterior
     * @return array{etiquetas: list<string>, actual: array{curva: string, area: string}, anterior: array{curva: string, area: string}, guias: list<array{porcentaje: float, valor: int}>, puntos: list<array{x: float, yActual: float, yAnterior: float, actual: int, anterior: int, etiqueta: string}>}
     */
    public function actividad(array $comparacion): array
    {
        $actual = array_map(static fn (array $fila): int => (int) ($fila['actual'] ?? 0), $comparacion);
        $anterior = array_map(static fn (array $fila): int => (int) ($fila['anterior'] ?? 0), $comparacion);
        $maximo = $this->techo(max([0, ...$actual, ...$anterior]));
        $cantidad = count($comparacion);
        $paso = $cantidad > 1 ? self::ANCHO / ($cantidad - 1) : 0;
        $puntosActual = [];
        $puntosAnterior = [];
        $puntos = [];

        foreach ($comparacion as $indice => $fila) {
            $x = $cantidad > 1 ? round($indice * $paso, 2) : self::ANCHO / 2;
            $yActual = round(self::ALTO - self::ALTO * $actual[$indice] / $maximo, 2);
            $yAnterior = round(self::ALTO - self::ALTO * $anterior[$indice] / $maximo, 2);
            $puntosActual[] = [$x, $yActual];
            $puntosAnterior[] = [$x, $yAnterior];
            $puntos[] = ['x' => $x, 'yActual' => $yActual, 'yAnterior' => $yAnterior, 'actual' => $actual[$indice], 'anterior' => $anterior[$indice], 'etiqueta' => (string) ($fila['etiqueta'] ?? '')];
        }

        $guias = [];

        foreach ([1, 0.75, 0.5, 0.25, 0] as $fraccion) {
            $guias[] = ['porcentaje' => round(100 - 100 * $fraccion, 2), 'valor' => (int) round($maximo * $fraccion)];
        }

        $resultado = [
            'etiquetas' => array_map(static fn (array $fila): string => (string) ($fila['etiqueta'] ?? ''), $comparacion),
            'actual' => ['curva' => $this->curva($puntosActual), 'area' => $this->areaCurva($puntosActual)],
            'anterior' => ['curva' => $this->curva($puntosAnterior), 'area' => $this->areaCurva($puntosAnterior)],
            'guias' => $guias,
            'puntos' => $puntos,
        ];

        return $resultado;
    }

    /** Caja de la dona con sus etiquetas, en píxeles: las etiquetas nunca salen de la caja. */
    public const DONA_ANCHO = 300;

    public const DONA_ALTO = 170;

    public const DONA_DIAMETRO = 110;

    /**
     * Posición de la etiqueta de cada segmento alrededor de la dona, en píxeles dentro de una caja de DONA_ANCHO x DONA_ALTO.
     * Las del lado derecho empiezan en «x» y las del izquierdo terminan en «x»; «maximo» es el ancho disponible hasta el borde.
     *
     * @param list<array<string, mixed>> $segmentos resultado de dona()
     * @return list<array<string, mixed>>
     */
    public function etiquetasDona(array $segmentos): array
    {
        $acumulado = 0.0;
        $centroX = self::DONA_ANCHO / 2;
        $centroY = self::DONA_ALTO / 2;
        $radio = self::DONA_DIAMETRO / 2 + 10;
        $resultado = [];

        foreach ($segmentos as $segmento) {
            $medio = $acumulado + (float) $segmento['porcentaje'] / 2;
            $angulo = deg2rad($medio * 3.6 - 90);
            $derecha = cos($angulo) >= 0;
            $x = $centroX + $radio * cos($angulo);
            $segmento['alineacion'] = $derecha ? 'izquierda' : 'derecha';
            $segmento['x'] = (int) round($derecha ? $x : self::DONA_ANCHO - $x);
            $segmento['y'] = (int) round(max(14, min(self::DONA_ALTO - 14, $centroY + ($radio + 6) * sin($angulo))));
            $segmento['maximo'] = (int) round($derecha ? self::DONA_ANCHO - $x : $x);
            $acumulado += (float) $segmento['porcentaje'];
            $resultado[] = $segmento;
        }

        return $resultado;
    }

    /**
     * Marcas del eje horizontal para barras (0, la mitad y el máximo redondo).
     *
     * @param list<float|int|string> $valores
     * @return array{maximo: int, marcas: list<int>}
     */
    public function ejeBarras(array $valores): array
    {
        $numeros = array_map(static fn ($valor): float => (float) $valor, $valores);
        $maximo = $this->techo((int) ceil($numeros === [] ? 0 : max($numeros)));
        $resultado = ['maximo' => $maximo, 'marcas' => [0, (int) round($maximo / 2), $maximo]];

        return $resultado;
    }

    /** Curva suave que pasa por todos los puntos (Catmull-Rom convertida a Bézier). @param list<array{0: float, 1: float}> $puntos */
    private function curva(array $puntos): string
    {
        $camino = '';
        $cantidad = count($puntos);

        if ($cantidad > 0) {
            $camino = 'M' . $puntos[0][0] . ',' . $puntos[0][1];

            for ($i = 0; $i < $cantidad - 1; $i++) {
                $p0 = $puntos[max(0, $i - 1)];
                $p1 = $puntos[$i];
                $p2 = $puntos[$i + 1];
                $p3 = $puntos[min($cantidad - 1, $i + 2)];
                $c1 = [round($p1[0] + ($p2[0] - $p0[0]) / 6, 2), round(max(0, min(self::ALTO, $p1[1] + ($p2[1] - $p0[1]) / 6)), 2)];
                $c2 = [round($p2[0] - ($p3[0] - $p1[0]) / 6, 2), round(max(0, min(self::ALTO, $p2[1] - ($p3[1] - $p1[1]) / 6)), 2)];
                $camino .= ' C' . $c1[0] . ',' . $c1[1] . ' ' . $c2[0] . ',' . $c2[1] . ' ' . $p2[0] . ',' . $p2[1];
            }
        }

        return $camino;
    }

    /** @param list<array{0: float, 1: float}> $puntos */
    private function areaCurva(array $puntos): string
    {
        $area = '';

        if ($puntos !== []) {
            $area = $this->curva($puntos) . ' L' . $puntos[count($puntos) - 1][0] . ',' . self::ALTO . ' L' . $puntos[0][0] . ',' . self::ALTO . ' Z';
        }

        return $area;
    }

    /**
     * @param list<int> $valores
     * @return array{maximo: int, linea: string, area: string, puntos: list<array{0: float, 1: float}>}
     */
    private function serie(array $valores): array
    {
        $maximo = $this->techo($valores === [] ? 0 : max($valores));
        $cantidad = max(1, count($valores));
        $paso = self::ANCHO / $cantidad;
        $puntos = [];

        foreach ($valores as $indice => $valor) {
            $puntos[] = [round($indice * $paso + $paso / 2, 2), round(self::ALTO - (self::ALTO * $valor / $maximo), 2)];
        }

        $linea = implode(' ', array_map(static fn (array $punto): string => $punto[0] . ',' . $punto[1], $puntos));
        $area = $puntos === []
            ? ''
            : 'M' . $puntos[0][0] . ',' . self::ALTO . ' L' . str_replace(' ', ' L', $linea) . ' L' . $puntos[count($puntos) - 1][0] . ',' . self::ALTO . ' Z';

        return ['maximo' => $maximo, 'linea' => $linea, 'area' => $area, 'puntos' => $puntos];
    }

    /** @return list<array{y: float, valor: int}> */
    private function guias(int $maximo): array
    {
        $guias = [];

        foreach ([0, 0.5, 1] as $fraccion) {
            $guias[] = ['y' => round(self::ALTO - self::ALTO * $fraccion, 2), 'valor' => (int) round($maximo * $fraccion)];
        }

        return $guias;
    }

    /** Máximo "redondo" para el eje (1, 2, 5, 10, 20, 50...). */
    private function techo(int $valor): int
    {
        $escala = 1;

        while ($escala * 10 < $valor) {
            $escala *= 10;
        }

        $resultado = 0;

        foreach ([1, 2, 5, 10] as $multiplo) {
            $resultado = $resultado === 0 && $escala * $multiplo >= $valor ? $escala * $multiplo : $resultado;
        }

        return max(1, $resultado);
    }
}
