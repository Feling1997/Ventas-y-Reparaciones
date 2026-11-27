<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $reporte['titulo'] }}</title>
    <style>
        @page {
            margin: 10mm;
            size: A4 {{ $orientacion }};
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: #fff;
            color: #172033;
            font-family: Arial, DejaVu Sans, sans-serif;
            font-size: 10px;
            margin: 0;
        }

        .acciones-reporte {
            display: flex;
            gap: .5rem;
            justify-content: flex-end;
            margin: 0 auto .75rem;
            max-width: {{ $anchoReporte }};
        }

        .acciones-reporte button {
            background: #0e7490;
            border: 0;
            border-radius: 6px;
            color: #fff;
            cursor: pointer;
            font-weight: 700;
            padding: .5rem .8rem;
        }

        .reporte {
            margin: 0 auto;
            max-width: {{ $anchoReporte }};
            width: 100%;
        }

        .reporte-cabecera {
            border-bottom: 2px solid #334155;
            margin-bottom: 4mm;
            padding-bottom: 3mm;
        }

        .reporte-titulo {
            font-size: 18px;
            margin: 3mm 0 1mm;
            text-align: center;
        }

        .reporte-meta {
            color: #64748b;
            display: flex;
            flex-wrap: wrap;
            gap: 1mm 6mm;
            justify-content: center;
        }

        .reporte-nota {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            margin: 0 0 3mm;
            padding: 2mm 3mm;
        }

        table {
            border-collapse: collapse;
            table-layout: auto;
            width: 100%;
        }

        thead {
            display: table-header-group;
        }

        tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        th,
        td {
            border: 1px solid #cbd5e1;
            overflow-wrap: anywhere;
            padding: 1.8mm 2mm;
            vertical-align: top;
        }

        th {
            background: #e8edf3;
            color: #1e293b;
            font-size: 9px;
            letter-spacing: .02em;
            text-align: left;
            text-transform: uppercase;
        }

        td.valor-numero,
        th.valor-numero {
            text-align: right;
            white-space: nowrap;
        }

        tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        tfoot td {
            background: #e8edf3;
            font-weight: 800;
        }

        .sin-registros {
            color: #64748b;
            padding: 8mm;
            text-align: center;
        }

        .reporte-pie {
            border-top: 1px solid #cbd5e1;
            color: #64748b;
            margin-top: 4mm;
            padding-top: 2mm;
            text-align: center;
            white-space: pre-line;
        }

        @media print {
            .acciones-reporte {
                display: none;
            }
        }
    </style>
</head>
<body>
@php
    $formatear = static function (mixed $valor, string $tipo, ?string $monedaFormateada = null): string {
        $visible = trim((string) ($valor ?? ''));

        if ($tipo === 'moneda') {
            $visible = trim((string) $monedaFormateada);
        } elseif ($tipo === 'numero') {
            $visible = number_format((float) $valor, 3, ',', '.');
            $visible = rtrim(rtrim($visible, '0'), ',');
        } elseif ($tipo === 'entero') {
            $visible = number_format((int) $valor, 0, ',', '.');
        } elseif ($tipo === 'fecha' && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $visible, $partes)) {
            $visible = $partes[3].'/'.$partes[2].'/'.$partes[1];
        } elseif ($tipo === 'fecha_hora' && preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/', $visible, $partes)) {
            $visible = $partes[3].'/'.$partes[2].'/'.$partes[1].' '.$partes[4].':'.$partes[5];
        }

        if ($visible === '') {
            $visible = '—';
        }

        return $visible;
    };
    $tiposNumericos = ['moneda', 'numero', 'entero'];
    $pie = trim((string) ($empresa['texto_pie_ticket'] ?? ''));
@endphp

@unless ($paraPdf)
    <div class="acciones-reporte">
        <button type="button" onclick="window.print()">Imprimir</button>
        <button type="button" onclick="window.close()">Cerrar</button>
    </div>
@endunless

<main class="reporte">
    <header class="reporte-cabecera">
        <x-encabezado-comercio-ventas :configuracion="$empresa" :medidas="$medidas" />
        <style>
            .reporte-cabecera .encabezado-comercio-ventas__datos {
                display: block;
                font-size: 0;
            }

            .reporte-cabecera .encabezado-comercio-ventas__logo-marco {
                margin-left: auto;
                margin-right: auto;
                max-width: 190mm;
            }

            .reporte-cabecera .encabezado-comercio-ventas__dato {
                display: inline-block;
                font-size: 8.2px;
                padding-right: 3mm;
                vertical-align: top;
                white-space: normal;
                width: 33.333%;
            }

            .reporte-cabecera .encabezado-comercio-ventas__horarios {
                font-size: 8.2px;
                width: 100%;
            }
        </style>
        <h1 class="reporte-titulo">{{ $reporte['titulo'] }}</h1>
        <div class="reporte-meta">
            <span>Generado: {{ date('d/m/Y H:i') }}</span>
            <span>Período: {{ date('d/m/Y', strtotime($reporte['filtros']['desde'])) }} al {{ date('d/m/Y', strtotime($reporte['filtros']['hasta'])) }}</span>
            @if ($reporte['filtros']['cliente'] !== '')
                <span>Cliente: {{ $reporte['filtros']['cliente'] }}</span>
            @endif
            @if ($reporte['filtros']['producto'] !== '')
                <span>Producto: {{ $reporte['filtros']['producto'] }}</span>
            @endif
        </div>
    </header>

    @if ($reporte['nota'] !== '')
        <div class="reporte-nota">{{ $reporte['nota'] }}</div>
    @endif

    <table>
        <thead>
            <tr>
                @foreach ($reporte['columnas'] as $columna)
                    <th @class(['valor-numero' => in_array($columna['tipo'], $tiposNumericos, true)])>
                        {{ $columna['etiqueta'] }}
                    </th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($reporte['filas'] as $fila)
                <tr>
                    @foreach ($reporte['columnas'] as $columna)
                        <td @class(['valor-numero' => in_array($columna['tipo'], $tiposNumericos, true)])>
                            {{ $formatear(
                                $fila[$columna['clave']] ?? null,
                                $columna['tipo'],
                                $fila[$columna['clave'].'_formateado'] ?? null
                            ) }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td class="sin-registros" colspan="{{ count($reporte['columnas']) }}">
                        No hay información para los filtros seleccionados.
                    </td>
                </tr>
            @endforelse
        </tbody>
        @if ($reporte['totales'] !== [] || $reporte['totales_monetarios'] !== [])
            <tfoot>
                @if ($reporte['totales'] !== [])
                    <tr>
                        @foreach ($reporte['columnas'] as $indice => $columna)
                            <td @class(['valor-numero' => in_array($columna['tipo'], $tiposNumericos, true)])>
                                @if ($indice === 0)
                                    Totales
                                @elseif (array_key_exists($columna['clave'], $reporte['totales']))
                                    {{ $formatear($reporte['totales'][$columna['clave']], $columna['tipo']) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endif
                @foreach ($reporte['totales_monetarios'] as $totalMonetario)
                    <tr>
                        @foreach ($reporte['columnas'] as $indice => $columna)
                            <td @class(['valor-numero' => in_array($columna['tipo'], $tiposNumericos, true)])>
                                @if ($indice === 0)
                                    Total {{ $totalMonetario['codigo'] }}
                                @elseif (array_key_exists($columna['clave'], $totalMonetario['valores_formateados']))
                                    {{ $totalMonetario['valores_formateados'][$columna['clave']] }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tfoot>
        @endif
    </table>

    @if ($pie !== '')
        <footer class="reporte-pie">{{ $pie }}</footer>
    @endif
</main>
</body>
</html>
