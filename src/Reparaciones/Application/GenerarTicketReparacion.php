<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\ReparacionRepository;
use Ventas\Reparaciones\Domain\Servicios\EnlacesReparaciones;

final class GenerarTicketReparacion
{
    public function __construct(
        private readonly ObtenerConfiguracionReparaciones $obtenerConfiguracion,
        private readonly ReparacionRepository $reparaciones,
        private readonly EnlacesReparaciones $enlaces
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function ejecutar(int $reparacionId, bool $incluirPin = false): array
    {
        $reparacion = $this->reparaciones->datosTicket($reparacionId);
        $resultado = [
            'ok' => $reparacion !== null,
            'reparacion_id' => $reparacionId,
            'html' => $reparacion !== null
                ? $this->html($reparacion, $this->obtenerConfiguracion->ejecutar(), $incluirPin)
                : '',
        ];

        return $resultado;
    }

    /**
     * @param  array<string, mixed>  $reparacion
     * @param  array<string, string>  $configuracion
     */
    private function html(array $reparacion, array $configuracion, bool $incluirPin): string
    {
        $equipo = trim((string) ($reparacion['equipo_marca'].' '.$reparacion['equipo_modelo']));
        $cliente = trim((string) ($reparacion['contacto_nombre'].' '.$reparacion['contacto_apellido']));
        $estado = (string) $reparacion['estado'];
        $entregada = $estado === 'ENTREGADO';
        $pin = $incluirPin ? $reparacion['pin_telefono'] : null;
        $formato = $this->formato((string) ($configuracion['formato_impresion'] ?? '80'));
        $estilo = $this->estiloFormato($formato);
        $lineas = [
            '<!doctype html><html lang="es"><head><meta charset="utf-8">',
            '<meta name="viewport" content="width=device-width,initial-scale=1">',
            '<title>Ticket '.$this->escapar((string) $reparacion['codigo']).'</title>',
            '<style>',
            '*{box-sizing:border-box}html,body{background:#fff;color:#000;height:auto;margin:0;min-height:0;overflow:visible;padding:0;width:100%}',
            'body{font-family:Arial,Helvetica,sans-serif;font-size:var(--fuente);line-height:1.35}',
            '.ticket{background:#fff;height:auto;margin:0 auto;max-width:none;min-height:0;overflow:visible;padding:var(--margen);width:100%}',
            '.ticket-inicio{break-inside:avoid;page-break-inside:avoid;width:100%}.cabecera{break-after:avoid-page;page-break-after:avoid;text-align:left;width:100%}.cabecera-imagen-marco{display:contents}.cabecera-imagen{display:block;height:auto;margin:0 0 6px;max-width:100%;object-fit:contain;width:100%}.cabecera h1{font-size:1.45em;margin:0 0 4px}.cabecera p{margin:1px 0;overflow-wrap:anywhere}.horarios-atencion{break-inside:avoid;margin-top:5px;page-break-inside:avoid;width:100%}.horarios-atencion h2{font-size:1em;margin:0 0 2px}.horario-atencion{line-height:1.2;margin-top:3px}.horario-atencion strong,.horario-atencion span{display:block}',
            '.codigo{border-bottom:2px solid #000;border-top:2px solid #000;break-before:avoid-page;font-size:1.15em;font-weight:700;margin:8px 0 10px;page-break-before:avoid;padding:6px 0;text-align:left;width:100%}',
            '.datos{display:grid;width:100%}.fila{border-bottom:1px solid #555;display:grid;gap:8px;grid-template-columns:minmax(92px,30%) minmax(0,1fr);padding:6px 0;width:100%}.etiqueta{font-weight:700}.valor{min-width:0;overflow-wrap:anywhere;white-space:pre-wrap}',
            '.pie{border-top:1px dashed #000;margin-top:14px;padding-top:10px;text-align:center;width:100%}.pie p{margin:3px 0}',
            '@media(max-width:360px){.fila{gap:2px;grid-template-columns:1fr}.ticket{padding:var(--margen)}}',
            '@media print{:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .cabecera{column-gap:4mm;display:grid;font-size:93%;grid-template-columns:repeat(3,minmax(0,1fr));row-gap:0}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .cabecera-imagen-marco{display:block;grid-column:1/-1;margin:0;overflow:hidden;width:100%}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .cabecera-imagen{height:auto;margin:-28.523% 0 -32.215% -13.087%;max-width:none;width:131.544%}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .cabecera h1{grid-column:1/-1;line-height:1.1;margin:0}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .cabecera p{line-height:1.15;margin:0;min-width:0}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .horarios-atencion{grid-column:1/-1;margin-top:1mm}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .horarios-atencion h2{line-height:1.1;margin:0 0 .5mm}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .horarios-atencion__lista{display:grid;gap:.5mm 4mm;grid-template-columns:repeat(3,minmax(0,1fr))}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .horario-atencion{margin:0}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .codigo{margin:2mm 0 .5mm;padding:1.5mm 0}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .datos{margin:0}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .fila{gap:4mm;grid-template-columns:minmax(42mm,24%) minmax(0,1fr);line-height:1.18;padding:1.5mm 0}:is(body[data-formato="a4"],body[data-formato="carta"],body[data-formato="oficio"],body[data-formato="a5"],body[data-formato="a6"]) .pie{margin-top:2mm;padding-top:2mm}}',
            '@media print{'.$estilo['pagina'].'html{background:#fff;height:auto;margin:0;min-height:0;overflow:visible;padding:0;width:100%}body{background:#fff;height:auto;margin:0 auto;max-width:var(--ancho-papel);min-height:0;overflow:visible;padding:0;width:var(--ancho-papel)}.ticket{height:auto;margin:0 auto;max-width:none;min-height:0;overflow:visible;padding:var(--padding-impresion);width:100%}.ticket-inicio{break-inside:avoid;page-break-inside:avoid}.cabecera{break-after:avoid-page;page-break-after:avoid}.cabecera-imagen{break-inside:avoid;page-break-inside:avoid;width:100%}.codigo{break-before:avoid-page;page-break-before:avoid}.datos{display:block}.fila{border-color:#000;break-inside:avoid;page-break-inside:avoid}.codigo,.pie{border-color:#000}}',
            ':root{--ancho-papel:'.$estilo['ancho'].';--fuente:'.$estilo['fuente'].';--margen:'.$estilo['margen'].';--padding-impresion:'.$estilo['padding_impresion'].'}',
            '</style></head><body data-formato="'.$this->escapar($formato).'">',
            '<main class="ticket">',
            '<section class="ticket-inicio">',
            $this->cabecera($configuracion),
            '<div class="codigo">Reparación '.$this->escapar((string) $reparacion['codigo']).'</div>',
            '</section>',
            '<section class="datos">',
            $this->fila('Fecha de ingreso', $this->fecha($reparacion['fecha_ingreso'])),
            $this->fila('Cliente', $cliente),
            $this->fila('Teléfono', (string) $reparacion['contacto_telefono']),
            $this->filaOpcional('PIN', $pin),
            $this->fila('Equipo', $equipo),
            $this->filaOpcional('Accesorios entregados', $reparacion['equipo_observaciones']),
            $this->filaOpcional('Problema informado', $reparacion['problema']),
            $this->filaOpcional('Diagnóstico', $reparacion['diagnostico']),
            $this->fila('Estado', $this->estado($estado)),
            $this->fila('Precio', '$ '.$this->dinero($reparacion['precio'])),
            $this->filaOpcional('Seña', (float) $reparacion['entrega_parcial'] > 0 ? '$ '.$this->dinero($reparacion['entrega_parcial']) : null),
            $entregada ? $this->filaOpcional('Garantía', $reparacion['garantia']) : '',
            $this->filaOpcional('Fecha de entrega', $this->fecha($reparacion['fecha_entrega'])),
            '</section>',
            '<footer class="pie">',
            $this->parrafoOpcional($configuracion['texto_ticket'] ?? 'Gracias por su visita'),
            '</footer>',
            '</main></body></html>',
        ];
        $html = implode('', $lineas);

        return $html;
    }

    /**
     * @param  array<string, string>  $configuracion
     */
    private function cabecera(array $configuracion): string
    {
        $tieneImagen = trim((string) ($configuracion['imagen_encabezado'] ?? '')) !== '';
        $monocromatica = ($configuracion['adaptar_imagen_monocromatica'] ?? '0') === '1';
        $consulta = $monocromatica ? '?monocromatica=1' : '';
        $imagen = $tieneImagen
            ? '<div class="cabecera-imagen-marco"><img class="cabecera-imagen" src="'.$this->escapar($this->enlaces->imagenEncabezado().$consulta).'" alt="Encabezado del comercio"></div>'
            : '';
        $campos = [
            ['nombre_comercio', '', 'imprimir_nombre_comercio', true],
            ['razon_social', 'Razón social', 'imprimir_razon_social', false],
            ['cuit', 'CUIT', 'imprimir_cuit', false],
            ['ingresos_brutos', 'Ingresos Brutos', 'imprimir_ingresos_brutos', false],
            ['direccion_comercio', 'Dirección', 'imprimir_direccion_comercio', false],
            ['ciudad', 'Ciudad', 'imprimir_ciudad', false],
            ['provincia', 'Provincia', 'imprimir_provincia', false],
            ['codigo_postal', 'Código postal', 'imprimir_codigo_postal', false],
            ['telefono_comercio', 'Teléfono', 'imprimir_telefono_comercio', false],
            ['whatsapp', 'WhatsApp', 'imprimir_whatsapp', false],
            ['email', 'Email', 'imprimir_email', false],
            ['instagram', 'Instagram', 'imprimir_instagram', false],
            ['facebook', 'Facebook', 'imprimir_facebook', false],
            ['sitio_web', 'Sitio web', 'imprimir_sitio_web', false],

        ];
        $datos = '';

        foreach ($campos as [$clave, $etiqueta, $indicador, $esTitulo]) {
            $imprimir = ($configuracion[$indicador] ?? '1') === '1';
            $valor = trim((string) ($configuracion[$clave] ?? ''));

            if ($imprimir && $valor !== '') {
                $datos .= $this->datoCabecera($etiqueta, $valor, $esTitulo);
            }
        }

        $html = '<header class="cabecera">'.$imagen.$datos.$this->horariosAtencion($configuracion['horario_comercial'] ?? '[]').'</header>';

        return $html;
    }

    private function horariosAtencion(mixed $valor): string
    {
        $horarios = json_decode((string) ($valor ?? '[]'), true);
        $diasPermitidos = [
            'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo',
            'Lunes a Viernes', 'Lunes a Sábado', 'Martes a Viernes', 'Sábado y Domingo', 'Todos los días',
        ];
        $filas = '';

        foreach (is_array($horarios) ? $horarios : [] as $horario) {
            $dias = is_array($horario) ? trim((string) ($horario['dias'] ?? '')) : '';
            $desde = is_array($horario) ? trim((string) ($horario['desde'] ?? '')) : '';
            $hasta = is_array($horario) ? trim((string) ($horario['hasta'] ?? '')) : '';
            $valido = is_array($horario)
                && in_array($dias, $diasPermitidos, true)
                && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $desde) === 1
                && preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/', $hasta) === 1;

            if ($valido) {
                $filas .= '<div class="horario-atencion"><strong>'.$this->escapar($dias).'</strong><span>'.$this->escapar($desde).' a '.$this->escapar($hasta).'</span></div>';
            }
        }

        $html = $filas !== ''
            ? '<section class="horarios-atencion"><h2>Horario de atención</h2><div class="horarios-atencion__lista">'.$filas.'</div></section>'
            : '';

        return $html;
    }

    /**
     * @return array{pagina: string, fuente: string, margen: string, ancho: string, padding_impresion: string}
     */
    private function estiloFormato(string $formato): array
    {
        $estilos = [
            '57' => ['pagina' => '@page{size:auto;margin:0}', 'fuente' => '11px', 'margen' => '2.5mm', 'ancho' => '57mm', 'padding_impresion' => '2.5mm'],
            '58' => ['pagina' => '@page{size:auto;margin:0}', 'fuente' => '11px', 'margen' => '2.5mm', 'ancho' => '58mm', 'padding_impresion' => '2.5mm'],
            '76' => ['pagina' => '@page{size:auto;margin:0}', 'fuente' => '12px', 'margen' => '3mm', 'ancho' => '76mm', 'padding_impresion' => '3mm'],
            '80' => ['pagina' => '@page{size:auto;margin:0}', 'fuente' => '12.5px', 'margen' => '3mm', 'ancho' => '80mm', 'padding_impresion' => '3mm'],
            '112' => ['pagina' => '@page{size:auto;margin:0}', 'fuente' => '13px', 'margen' => '3mm', 'ancho' => '112mm', 'padding_impresion' => '3mm'],
            'a6' => ['pagina' => '@page{size:A6 portrait;margin:6mm}', 'fuente' => '12px', 'margen' => '6mm', 'ancho' => '100%', 'padding_impresion' => '0'],
            'a5' => ['pagina' => '@page{size:A5 portrait;margin:7mm}', 'fuente' => '13px', 'margen' => '7mm', 'ancho' => '100%', 'padding_impresion' => '0'],
            'a4' => ['pagina' => '@page{size:A4 portrait;margin:8mm}', 'fuente' => '14px', 'margen' => '8mm', 'ancho' => '100%', 'padding_impresion' => '0'],
            'carta' => ['pagina' => '@page{size:Letter portrait;margin:8mm}', 'fuente' => '14px', 'margen' => '8mm', 'ancho' => '100%', 'padding_impresion' => '0'],
            'oficio' => ['pagina' => '@page{size:216mm 330mm;margin:8mm}', 'fuente' => '14px', 'margen' => '8mm', 'ancho' => '100%', 'padding_impresion' => '0'],
        ];
        $estilo = $estilos[$formato];

        return $estilo;
    }

    private function formato(string $formato): string
    {
        $permitidos = ['57', '58', '76', '80', '112', 'a6', 'a5', 'a4', 'carta', 'oficio'];
        $seleccionado = in_array($formato, $permitidos, true) ? $formato : '80';

        return $seleccionado;
    }

    private function datoCabecera(string $etiqueta, string $valor, bool $esTitulo): string
    {
        $html = $esTitulo
            ? '<h1>'.$this->escapar($valor).'</h1>'
            : '<p>'.($etiqueta !== '' ? '<strong>'.$this->escapar($etiqueta).':</strong> ' : '').$this->escapar($valor).'</p>';

        return $html;
    }

    private function fila(string $clave, string $valor): string
    {
        $html = '<div class="fila"><span class="etiqueta">'.$this->escapar($clave).'</span><span class="valor">'.$this->escapar($valor).'</span></div>';

        return $html;
    }

    private function filaOpcional(string $clave, mixed $valor): string
    {
        $texto = trim((string) ($valor ?? ''));
        $html = $texto !== '' ? $this->fila($clave, $texto) : '';

        return $html;
    }

    private function parrafoOpcional(mixed $valor): string
    {
        $texto = trim((string) ($valor ?? ''));
        $html = $texto !== '' ? '<p>'.$this->escapar($texto).'</p>' : '';

        return $html;
    }

    private function fecha(mixed $valor): string
    {
        $fecha = $valor instanceof \DateTimeInterface ? $valor->format('d/m/Y H:i') : trim((string) ($valor ?? ''));

        return $fecha;
    }

    private function dinero(mixed $valor): string
    {
        $dinero = number_format((float) $valor, 2, ',', '.');

        return $dinero;
    }

    private function estado(string $estado): string
    {
        $estados = [
            'EN_REPARACION' => 'En reparación',
            'ENTREGADO' => 'Entregado',
            'SIN_SOLUCION' => 'Sin solución',
        ];
        $visible = $estados[$estado] ?? $estado;

        return $visible;
    }

    /**
     * Escapa el texto igual que el helper de Laravel.
     */
    private function escapar(string $texto): string
    {
        $escapado = htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8', true);

        return $escapado;
    }
}
