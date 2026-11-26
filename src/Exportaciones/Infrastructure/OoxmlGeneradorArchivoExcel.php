<?php

declare(strict_types=1);

namespace Ventas\Exportaciones\Infrastructure;

use DateTimeImmutable;
use RuntimeException;
use Ventas\Exportaciones\Domain\Servicios\GeneradorArchivoExcel;
use ZipArchive;

final class OoxmlGeneradorArchivoExcel implements GeneradorArchivoExcel
{
    public function generar(array $reporte, array $empresa): array
    {
        $rutaTemporal = tempnam(sys_get_temp_dir(), 'reporte_excel_');

        if ($rutaTemporal === false) {
            throw new RuntimeException('No fue posible preparar el archivo Excel.');
        }

        $zip = new ZipArchive;
        $abierto = $zip->open($rutaTemporal, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        if ($abierto !== true) {
            throw new RuntimeException('No fue posible crear el archivo Excel.');
        }

        $fechaGeneracion = new DateTimeImmutable;
        $zip->addFromString('[Content_Types].xml', $this->tiposContenido());
        $zip->addFromString('_rels/.rels', $this->relacionesRaiz());
        $zip->addFromString('docProps/app.xml', $this->propiedadesAplicacion());
        $zip->addFromString('docProps/core.xml', $this->propiedadesDocumento($reporte, $fechaGeneracion));
        $zip->addFromString('xl/workbook.xml', $this->libro((string) ($reporte['titulo'] ?? 'Reporte')));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->relacionesLibro());
        $zip->addFromString('xl/styles.xml', $this->estilos());
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            $this->hoja($reporte, $empresa, $fechaGeneracion)
        );
        $zip->close();
        $contenido = file_get_contents($rutaTemporal);
        unlink($rutaTemporal);

        if ($contenido === false) {
            throw new RuntimeException('No fue posible leer el archivo Excel generado.');
        }

        $nombre = $this->nombreArchivo((string) ($reporte['id'] ?? 'reporte'), $fechaGeneracion);
        $resultado = ['nombre' => $nombre, 'contenido' => $contenido];

        return $resultado;
    }

    private function hoja(array $reporte, array $empresa, DateTimeImmutable $fechaGeneracion): string
    {
        $columnas = is_array($reporte['columnas'] ?? null) ? $reporte['columnas'] : [];
        $filas = is_array($reporte['filas'] ?? null) ? $reporte['filas'] : [];
        $totales = is_array($reporte['totales'] ?? null) ? $reporte['totales'] : [];
        $totalesMonetarios = is_array($reporte['totales_monetarios'] ?? null)
            ? $reporte['totales_monetarios']
            : [];
        $cantidadColumnas = max(count($columnas), 1);
        $ultimaColumna = $this->letraColumna($cantidadColumnas);
        $filasXml = [];
        $filasCombinadas = [];
        $numeroFila = 1;

        foreach ($this->lineasComercio($empresa) as $linea) {
            $filasXml[] = $this->filaCombinada(
                $numeroFila,
                $ultimaColumna,
                (string) $linea['texto'],
                (int) $linea['estilo']
            );
            $filasCombinadas[] = $numeroFila;
            $numeroFila++;
        }

        $filasXml[] = $this->filaCombinada(
            $numeroFila,
            $ultimaColumna,
            (string) ($reporte['titulo'] ?? 'Reporte'),
            2
        );
        $filasCombinadas[] = $numeroFila;
        $numeroFila++;
        $filasXml[] = $this->filaCombinada(
            $numeroFila,
            $ultimaColumna,
            'Generado: '.$fechaGeneracion->format('d/m/Y H:i'),
            3
        );
        $filasCombinadas[] = $numeroFila;
        $numeroFila++;
        $filasXml[] = $this->filaCombinada(
            $numeroFila,
            $ultimaColumna,
            $this->descripcionFiltros($reporte),
            3
        );
        $filasCombinadas[] = $numeroFila;
        $numeroFila++;
        $filasXml[] = $this->filaCombinada(
            $numeroFila,
            $ultimaColumna,
            (string) ($reporte['nota'] ?? ''),
            13
        );
        $filasCombinadas[] = $numeroFila;
        $numeroFila++;
        $filaEncabezado = $numeroFila;
        $filasXml[] = $this->filaEncabezados($columnas, $filaEncabezado);
        $numeroFila++;

        foreach ($filas as $fila) {
            $filasXml[] = $this->filaDatos($numeroFila, $columnas, is_array($fila) ? $fila : []);
            $numeroFila++;
        }

        $ultimaFilaDatos = max($filaEncabezado, $numeroFila - 1);

        if ($totales !== []) {
            $filasXml[] = $this->filaTotales($numeroFila, $columnas, $totales);
            $numeroFila++;
        }

        foreach ($totalesMonetarios as $totalMonetario) {
            $grupo = is_array($totalMonetario) ? $totalMonetario : [];
            $valores = is_array($grupo['valores_formateados'] ?? null)
                ? $grupo['valores_formateados']
                : [];
            $etiqueta = 'Total '.(string) ($grupo['codigo'] ?? '');
            $filasXml[] = $this->filaTotales($numeroFila, $columnas, $valores, $etiqueta);
            $numeroFila++;
        }

        $ultimaFila = max($filaEncabezado, $numeroFila - 1);
        $dimensiones = 'A1:'.$ultimaColumna.$ultimaFila;
        $rangoFiltro = 'A'.$filaEncabezado.':'.$ultimaColumna.$ultimaFilaDatos;
        $combinaciones = implode('', array_map(
            static fn (int $fila): string => '<mergeCell ref="A'.$fila.':'.$ultimaColumna.$fila.'"/>',
            $filasCombinadas
        ));
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<dimension ref="'.$dimensiones.'"/>'
            .'<sheetViews><sheetView workbookViewId="0" showGridLines="0">'
            .'<pane ySplit="'.$filaEncabezado.'" topLeftCell="A'.($filaEncabezado + 1).'" activePane="bottomLeft" state="frozen"/>'
            .'</sheetView></sheetViews>'
            .'<sheetFormatPr defaultRowHeight="18"/>'
            .$this->columnasXml($columnas, $filas)
            .'<sheetData>'.implode('', $filasXml).'</sheetData>'
            .'<autoFilter ref="'.$rangoFiltro.'"/>'
            .'<mergeCells count="'.count($filasCombinadas).'">'.$combinaciones.'</mergeCells>'
            .'<pageMargins left="0.3" right="0.3" top="0.5" bottom="0.5" header="0.2" footer="0.2"/>'
            .'<pageSetup orientation="'.($cantidadColumnas > 6 ? 'landscape' : 'portrait').'" paperSize="9" fitToWidth="1" fitToHeight="0"/>'
            .'</worksheet>';

        return $xml;
    }

    private function filaCombinada(int $fila, string $ultimaColumna, string $valor, int $estilo): string
    {
        $celda = $this->celdaTexto('A'.$fila, $valor, $estilo);
        $alto = match ($estilo) {
            1 => 25,
            2 => 22,
            default => 19,
        };
        $xml = '<row r="'.$fila.'" spans="1:'.$this->numeroColumna($ultimaColumna)
            .'" ht="'.$alto.'" customHeight="1">'.$celda.'</row>';

        return $xml;
    }

    private function filaEncabezados(array $columnas, int $numeroFila): string
    {
        $celdas = [];

        foreach ($columnas as $indice => $columna) {
            $referencia = $this->letraColumna($indice + 1).$numeroFila;
            $celdas[] = $this->celdaTexto($referencia, (string) ($columna['etiqueta'] ?? ''), 4);
        }

        $xml = '<row r="'.$numeroFila.'" ht="24" customHeight="1">'.implode('', $celdas).'</row>';

        return $xml;
    }

    private function filaDatos(int $numeroFila, array $columnas, array $fila): string
    {
        $celdas = [];

        foreach ($columnas as $indice => $columna) {
            $clave = (string) ($columna['clave'] ?? '');
            $tipo = (string) ($columna['tipo'] ?? 'texto');
            $referencia = $this->letraColumna($indice + 1).$numeroFila;
            $valor = $tipo === 'moneda'
                ? ($fila[$clave.'_formateado'] ?? '')
                : ($fila[$clave] ?? '');
            $celdas[] = $this->celdaTipada($referencia, $valor, $tipo);
        }

        $xml = '<row r="'.$numeroFila.'">'.implode('', $celdas).'</row>';

        return $xml;
    }

    private function filaTotales(
        int $numeroFila,
        array $columnas,
        array $totales,
        string $etiqueta = 'Totales'
    ): string
    {
        $celdas = [];

        foreach ($columnas as $indice => $columna) {
            $clave = (string) ($columna['clave'] ?? '');
            $tipo = (string) ($columna['tipo'] ?? 'texto');
            $referencia = $this->letraColumna($indice + 1).$numeroFila;
            $valor = $indice === 0 ? $etiqueta : ($totales[$clave] ?? '');
            $estilo = $this->estiloTotal($tipo, $indice === 0);
            $celdas[] = is_numeric($valor)
                ? $this->celdaNumero($referencia, (string) $valor, $estilo)
                : $this->celdaTexto($referencia, (string) $valor, $estilo);
        }

        $xml = '<row r="'.$numeroFila.'" ht="22" customHeight="1">'.implode('', $celdas).'</row>';

        return $xml;
    }

    private function celdaTipada(string $referencia, mixed $valor, string $tipo): string
    {
        $celda = $this->celdaTexto($referencia, (string) $valor, 5);

        if (in_array($tipo, ['numero', 'entero'], true) && is_numeric($valor)) {
            $celda = $this->celdaNumero($referencia, (float) $valor, 6);
        } elseif ($tipo === 'moneda') {
            $celda = $this->celdaTexto($referencia, (string) $valor, 7);
        } elseif (in_array($tipo, ['fecha', 'fecha_hora'], true) && trim((string) $valor) !== '') {
            $fecha = new DateTimeImmutable((string) $valor);
            $estilo = $tipo === 'fecha_hora' ? 9 : 8;
            $celda = $this->celdaNumero($referencia, $this->numeroFechaExcel($fecha), $estilo);
        }

        return $celda;
    }

    private function celdaTexto(string $referencia, string $valor, int $estilo): string
    {
        $texto = $this->escaparXml($this->limpiarTexto($valor));
        $xml = '<c r="'.$referencia.'" s="'.$estilo.'" t="inlineStr"><is><t xml:space="preserve">'
            .$texto
            .'</t></is></c>';

        return $xml;
    }

    private function celdaNumero(string $referencia, float|string $valor, int $estilo): string
    {
        $texto = trim((string) $valor);
        $numero = preg_match('/^-?\d+(?:\.\d+)?$/D', $texto) === 1 ? $texto : '0';
        $numero = $numero === '-0' || $numero === '' ? '0' : $numero;
        $xml = '<c r="'.$referencia.'" s="'.$estilo.'" t="n"><v>'.$numero.'</v></c>';

        return $xml;
    }

    private function columnasXml(array $columnas, array $filas): string
    {
        $columnasXml = [];

        foreach ($columnas as $indice => $columna) {
            $clave = (string) ($columna['clave'] ?? '');
            $longitud = mb_strlen((string) ($columna['etiqueta'] ?? ''));

            foreach ($filas as $fila) {
                $valor = is_array($fila) ? (string) ($fila[$clave] ?? '') : '';
                $longitud = max($longitud, mb_strlen($this->limpiarTexto($valor)));
            }

            $ancho = min(max($longitud + 2, 12), 42);
            $numero = $indice + 1;
            $columnasXml[] = '<col min="'.$numero.'" max="'.$numero.'" width="'.$ancho.'" customWidth="1"/>';
        }

        $xml = '<cols>'.implode('', $columnasXml).'</cols>';

        return $xml;
    }

    /**
     * @param  array<string, mixed>  $empresa
     * @return array<int, array{texto: string, estilo: int}>
     */
    private function lineasComercio(array $empresa): array
    {
        $lineas = [];
        $nombre = $this->valorComercio($empresa, 'nombre_comercio');

        if ($nombre !== '') {
            $lineas[] = ['texto' => $nombre, 'estilo' => 1];
        }

        $grupos = [
            [
                ['razon_social', 'Razón social'],
                ['cuit', 'CUIT'],
                ['ingresos_brutos', 'Ingresos Brutos'],
            ],
            [
                ['direccion_comercio', 'Dirección'],
                ['ciudad', 'Ciudad'],
                ['provincia', 'Provincia'],
                ['codigo_postal', 'Código Postal'],
            ],
            [
                ['telefono_comercio', 'Teléfono'],
                ['whatsapp', 'WhatsApp'],
                ['email', 'Email'],
            ],
            [
                ['instagram', 'Instagram'],
                ['facebook', 'Facebook'],
                ['sitio_web', 'Sitio web'],
            ],
        ];

        foreach ($grupos as $grupo) {
            $partes = [];

            foreach ($grupo as [$clave, $etiqueta]) {
                $valor = $this->valorComercio($empresa, $clave);

                if ($valor !== '') {
                    $partes[] = $etiqueta.': '.$valor;
                }
            }

            if ($partes !== []) {
                $lineas[] = ['texto' => implode(' | ', $partes), 'estilo' => 3];
            }
        }

        $horarios = $this->horariosComercio($empresa);

        if ($horarios !== []) {
            $lineas[] = ['texto' => 'Horario: '.implode(' | ', $horarios), 'estilo' => 3];
        }

        return $lineas;
    }

    /**
     * @param  array<string, mixed>  $empresa
     */
    private function valorComercio(array $empresa, string $clave): string
    {
        $visible = (string) ($empresa['imprimir_'.$clave] ?? '1') === '1';
        $valor = $visible ? trim((string) ($empresa[$clave] ?? '')) : '';

        return $valor;
    }

    /**
     * @param  array<string, mixed>  $empresa
     * @return array<int, string>
     */
    private function horariosComercio(array $empresa): array
    {
        $visibles = (string) ($empresa['imprimir_horarios'] ?? '1') === '1';
        $decodificados = json_decode((string) ($empresa['horario_comercial'] ?? '[]'), true);
        $configurados = $visibles && is_array($decodificados) ? $decodificados : [];
        $horarios = [];

        foreach ($configurados as $horario) {
            $datos = is_array($horario) ? $horario : [];
            $dias = trim((string) ($datos['dias'] ?? ''));
            $desde = trim((string) ($datos['desde'] ?? ''));
            $hasta = trim((string) ($datos['hasta'] ?? ''));

            if ($dias !== '' && $desde !== '' && $hasta !== '') {
                $horarios[] = $dias.' '.$desde.' - '.$hasta;
            }
        }

        return $horarios;
    }

    private function descripcionFiltros(array $reporte): string
    {
        $filtros = is_array($reporte['filtros'] ?? null) ? $reporte['filtros'] : [];
        $partes = [];
        $etiquetas = [
            'desde' => 'Desde',
            'hasta' => 'Hasta',
            'cliente' => 'Cliente',
            'producto' => 'Producto',
            'tipo_lista_precio' => 'Lista',
        ];

        foreach ($etiquetas as $clave => $etiqueta) {
            $valor = trim((string) ($filtros[$clave] ?? ''));

            if ($valor !== '') {
                $partes[] = $etiqueta.': '.$valor;
            }
        }

        $descripcion = 'Filtros: '.($partes !== [] ? implode(' | ', $partes) : 'Sin filtros');

        return $descripcion;
    }

    private function estiloTotal(string $tipo, bool $esEtiqueta): int
    {
        $estilo = 10;

        if (! $esEtiqueta) {
            $estilo = match ($tipo) {
                'moneda' => 12,
                'numero', 'entero' => 11,
                default => 10,
            };
        }

        return $estilo;
    }

    private function numeroFechaExcel(DateTimeImmutable $fecha): float
    {
        $segundosDia = 86400;
        $numero = ($fecha->getTimestamp() / $segundosDia) + 25569;

        return $numero;
    }

    private function letraColumna(int $numero): string
    {
        $letras = '';

        while ($numero > 0) {
            $resto = ($numero - 1) % 26;
            $letras = chr(65 + $resto).$letras;
            $numero = intdiv($numero - 1, 26);
        }

        return $letras;
    }

    private function numeroColumna(string $letras): int
    {
        $numero = 0;

        foreach (str_split($letras) as $letra) {
            $numero = ($numero * 26) + (ord($letra) - 64);
        }

        return $numero;
    }

    private function limpiarTexto(string $texto): string
    {
        $limpio = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $texto);
        $resultado = trim((string) $limpio);

        return $resultado;
    }

    private function escaparXml(string $texto): string
    {
        $resultado = htmlspecialchars($texto, ENT_QUOTES | ENT_XML1, 'UTF-8');

        return $resultado;
    }

    private function nombreArchivo(string $reporte, DateTimeImmutable $fecha): string
    {
        $id = preg_replace('/[^a-z0-9-]+/', '-', strtolower($reporte));
        $nombre = 'reporte-'.trim((string) $id, '-').'-'.$fecha->format('Ymd-His').'.xlsx';

        return $nombre;
    }

    private function libro(string $titulo): string
    {
        $nombre = mb_substr(preg_replace('/[\\\\\/?*\[\]:]+/u', ' ', $titulo) ?? 'Reporte', 0, 31);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            .'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<bookViews><workbookView/></bookViews>'
            .'<sheets><sheet name="'.$this->escaparXml($nombre).'" sheetId="1" r:id="rId1"/></sheets>'
            .'</workbook>';

        return $xml;
    }

    private function estilos(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="3">'
            .'<numFmt numFmtId="165" formatCode="#,##0.###"/>'
            .'<numFmt numFmtId="167" formatCode="dd/mm/yyyy"/>'
            .'<numFmt numFmtId="168" formatCode="dd/mm/yyyy hh:mm"/>'
            .'</numFmts>'
            .'<fonts count="4">'
            .'<font><sz val="10"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="16"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="12"/><color rgb="FF1E3A5F"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="4">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1E3A5F"/><bgColor indexed="64"/></patternFill></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FFEAF0F6"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="2">'
            .'<border><left/><right/><top/><bottom/><diagonal/></border>'
            .'<border><left style="thin"><color rgb="FFD8E0E8"/></left><right style="thin"><color rgb="FFD8E0E8"/></right>'
            .'<top style="thin"><color rgb="FFD8E0E8"/></top><bottom style="thin"><color rgb="FFD8E0E8"/></bottom><diagonal/></border>'
            .'</borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="14">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="left" vertical="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"><alignment horizontal="left"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            .'<xf numFmtId="165" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"><alignment horizontal="right"/></xf>'
            .'<xf numFmtId="167" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="center"/></xf>'
            .'<xf numFmtId="168" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"><alignment horizontal="center"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="left"/></xf>'
            .'<xf numFmtId="165" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyNumberFormat="1" applyBorder="1"><alignment horizontal="right"/></xf>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"><alignment horizontal="right"/></xf>'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"><alignment horizontal="left" wrapText="1"/></xf>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'</styleSheet>';

        return $xml;
    }

    private function tiposContenido(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .'<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            .'<Override PartName="/docProps/app.xml" ContentType="application/vnd.openxmlformats-officedocument.extended-properties+xml"/>'
            .'</Types>';

        return $xml;
    }

    private function relacionesRaiz(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            .'<Relationship Id="rId3" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/extended-properties" Target="docProps/app.xml"/>'
            .'</Relationships>';

        return $xml;
    }

    private function relacionesLibro(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';

        return $xml;
    }

    private function propiedadesAplicacion(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Properties xmlns="http://schemas.openxmlformats.org/officeDocument/2006/extended-properties" '
            .'xmlns:vt="http://schemas.openxmlformats.org/officeDocument/2006/docPropsVTypes">'
            .'<Application>Sistema de Ventas</Application>'
            .'</Properties>';

        return $xml;
    }

    private function propiedadesDocumento(array $reporte, DateTimeImmutable $fecha): string
    {
        $titulo = $this->escaparXml((string) ($reporte['titulo'] ?? 'Reporte'));
        $creado = $fecha->format('Y-m-d\TH:i:s\Z');
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" '
            .'xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" '
            .'xmlns:dcmitype="http://purl.org/dc/dcmitype/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            .'<dc:title>'.$titulo.'</dc:title><dc:creator>Sistema de Ventas</dc:creator>'
            .'<dcterms:created xsi:type="dcterms:W3CDTF">'.$creado.'</dcterms:created>'
            .'</cp:coreProperties>';

        return $xml;
    }
}
