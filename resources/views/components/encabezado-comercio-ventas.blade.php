@props(['configuracion' => [], 'medidas' => []])
@php
    $valor = static function (string $clave) use ($configuracion): string {
        $visible = ($configuracion['imprimir_'.$clave] ?? '1') === '1';
        $contenido = trim((string) ($configuracion[$clave] ?? ''));
        $resultado = $visible ? $contenido : '';

        return $resultado;
    };
    $campos = [
        ['razon_social', 'Razón social'],
        ['direccion_comercio', 'Dirección'],
        ['ciudad', 'Ciudad'],
        ['provincia', 'Provincia'],
        ['codigo_postal', 'Código Postal'],
        ['cuit', 'CUIT'],
        ['ingresos_brutos', 'Ingresos Brutos'],
        ['telefono_comercio', 'Teléfono'],
        ['whatsapp', 'WhatsApp'],
        ['email', 'Email'],
        ['instagram', 'Instagram'],
        ['facebook', 'Facebook'],
        ['sitio_web', 'Sitio web'],
    ];
    $nombre = $valor('nombre_comercio');
    $horarios = json_decode((string) ($configuracion['horario_comercial'] ?? '[]'), true);
    $horarios = is_array($horarios) && ($configuracion['imprimir_horarios'] ?? '1') === '1' ? $horarios : [];
    $logoRelativo = trim((string) ($configuracion['logo_ticket'] ?? ''));
    $raiz = realpath(base_path());
    $logoRuta = $logoRelativo !== '' ? realpath(base_path($logoRelativo)) : false;
    $logo = '';

    if (is_string($raiz) && is_string($logoRuta) && str_starts_with($logoRuta, $raiz) && is_file($logoRuta)) {
        $extension = strtolower(pathinfo($logoRuta, PATHINFO_EXTENSION));
        $mimes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'];
        $bytes = file_get_contents($logoRuta);

        if (is_string($bytes) && $bytes !== '') {
            $logo = 'data:'.($mimes[$extension] ?? 'image/png').';base64,'.base64_encode($bytes);
        }
    }

    $monocromatica = ($configuracion['adaptar_imagen_monocromatica'] ?? '0') === '1';
    $anchoComprobante = (int) round((float) rtrim((string) ($medidas['ticket_width'] ?? '80mm'), 'mm'));
    $distribucionDatos = in_array($anchoComprobante, [57, 58, 76, 80], true)
        ? 'encabezado-comercio-ventas__datos--una-columna'
        : ($anchoComprobante === 112 ? 'encabezado-comercio-ventas__datos--dos-columnas' : '');
@endphp

<style>
.encabezado-comercio-ventas{text-align:center;width:100%}.encabezado-comercio-ventas__logo-marco{display:block;margin:0 0 .35rem;max-width:100%;width:100%}.encabezado-comercio-ventas__logo{display:block;height:auto;margin:0;max-width:100%;object-fit:contain;width:100%}.encabezado-comercio-ventas__logo--mono{filter:grayscale(1) contrast(1.45) brightness(1.06)}.encabezado-comercio-ventas__nombre{font-size:1.18em;font-weight:800;line-height:1.1;margin:0 0 .2rem;overflow-wrap:anywhere}.encabezado-comercio-ventas__datos{display:flex;flex-wrap:wrap;gap:.08rem .65rem;text-align:left;width:100%}.encabezado-comercio-ventas__dato{flex:1 1 40mm;font-size:.82em;line-height:1.15;min-width:0;overflow-wrap:normal;white-space:nowrap}.encabezado-comercio-ventas__datos--una-columna .encabezado-comercio-ventas__dato{flex-basis:100%;width:100%}.encabezado-comercio-ventas__datos--dos-columnas .encabezado-comercio-ventas__dato{flex-basis:calc(50% - .325rem)}.encabezado-comercio-ventas__horarios{flex:0 0 100%;font-size:.82em;line-height:1.15;margin-top:.08rem;min-width:0;text-align:left;width:100%}.encabezado-comercio-ventas__horario{white-space:nowrap}
</style>

@if ($logo !== '' || $nombre !== '' || $horarios !== [] || collect($campos)->contains(fn (array $campo): bool => $valor($campo[0]) !== ''))
    <header class="encabezado-comercio-ventas">
        @if ($logo !== '')
            <div class="encabezado-comercio-ventas__logo-marco">
                <img
                    class="encabezado-comercio-ventas__logo @if($monocromatica) encabezado-comercio-ventas__logo--mono @endif"
                    src="{{ $logo }}"
                    alt="Logo del comercio"
                >
            </div>
        @endif
        @if ($nombre !== '')
            <div class="encabezado-comercio-ventas__nombre">{{ $nombre }}</div>
        @endif
        <div class="encabezado-comercio-ventas__datos {{ $distribucionDatos }}">
            @foreach ($campos as [$clave, $etiqueta])
                @php $contenido = $valor($clave); @endphp
                @if ($contenido !== '')
                    <div class="encabezado-comercio-ventas__dato"><strong>{{ $etiqueta }}:</strong> {{ $contenido }}</div>
                @endif
            @endforeach
            @if ($horarios !== [])
                <div class="encabezado-comercio-ventas__horarios">
                    <strong>Horario:</strong>
                    @foreach ($horarios as $horario)
                        @php
                            $dias = trim((string) ($horario['dias'] ?? ''));
                            $desde = trim((string) ($horario['desde'] ?? ''));
                            $hasta = trim((string) ($horario['hasta'] ?? ''));
                        @endphp
                        @if ($dias !== '' && $desde !== '' && $hasta !== '')
                            <div class="encabezado-comercio-ventas__horario">
                                {{ $dias }} {{ $desde }} - {{ $hasta }}
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif
        </div>
    </header>
@endif
