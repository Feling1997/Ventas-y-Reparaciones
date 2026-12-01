<?php

declare(strict_types=1);

namespace Ventas\Sistema\Application;

final class PresentarDiagnosticoSistema
{
    public function ejecutar(array $datos): array
    {
        $definiciones = [
            'php' => ['PHP', 'Revisá la versión de PHP utilizada por el servidor.'],
            'extensiones' => ['Extensiones de PHP', 'Habilitá la extensión indicada en el PHP del servidor.'],
            'mariadb' => ['Conexión al servidor MySQL', 'Revisá el servicio de base de datos y su configuración.'],
            'bases' => ['Bases de datos', 'Revisá la existencia y el acceso a las tres bases de esta instalación.'],
            'migraciones' => ['Migraciones comprobadas', 'Revisá las migraciones pendientes antes de aplicar cambios.'],
            'storage' => ['Almacenamiento', 'Revisá los permisos de la carpeta storage.'],
            'backups' => ['Backups', 'Revisá la pantalla Backups.'],
            'checks_reparaciones' => ['Comprobaciones de Reparaciones', 'Revisá la conexión, caché y configuración indicadas.'],
            'rendimiento' => ['Velocidad', 'Activá OPcache en Laragon (Menú › PHP › Extensiones › opcache) y reiniciá Apache.'],
        ];

        // La velocidad solo se muestra cuando el diagnóstico la midió (sistema liviano, pedido del 2026-12-01).
        if (! isset($datos['rendimiento'])) {
            unset($definiciones['rendimiento']);
        }
        $datos['checks_reparaciones'] = $datos['salud']['checks'] ?? ['estado' => 'WARNING', 'mensaje' => 'No se pudo consultar la salud actual de Reparaciones.'];
        $tarjetas = [];
        $problemas = [];
        $estado = 'OK';
        foreach ($definiciones as $clave => [$titulo, $recomendacion]) {
            $checks = $clave === 'backups' ? [['nombre' => 'Backups', 'estado' => $datos['backups']['estado'] ?? 'WARNING', 'mensaje' => implode(' ', array_column($datos['backups']['problemas'] ?? [], 'mensaje'))]]
                : $this->checks((array) ($datos[$clave] ?? []));
            $estados = array_column($checks, 'estado');
            $actual = in_array('ERROR', $estados, true) ? 'ERROR' : (array_intersect(['WARNING', 'PENDIENTE'], $estados) || $checks === [] ? 'WARNING' : 'OK');
            $tarjetas[] = ['nombre' => $titulo, 'estado' => $actual, 'cantidad' => count($checks), 'checks' => $checks];
            if ($actual !== 'OK') {
                $detalle = array_filter($checks, static fn (array $check): bool => $check['estado'] !== 'OK');
                $problemas[] = ['nombre' => $titulo, 'estado' => $actual, 'detalle' => $detalle, 'recomendacion' => $recomendacion];
            }
            if ($actual === 'ERROR' || $estado === 'OK') {
                $estado = $actual;
            }
        }
        $historial = [];
        foreach ($datos['incidentes_criticos'] ?? $datos['salud']['eventos_fallidos'] ?? [] as $evento) {
            $mensaje = (string) ($evento['mensaje'] ?? '');
            $historial[] = ['fecha' => (string) ($evento['fecha'] ?? ''), 'modulo' => 'Reparaciones', 'accion' => (string) ($evento['accion'] ?? ''),
                'descripcion' => str_contains($mensaje, 'Attempt to read property "nombre" on string') ? 'Se intentó leer el nombre de un objeto, pero se recibió texto.' : $this->seguro($mensaje),
                'severidad' => (string) ($evento['severidad'] ?? 'critico'), 'estado' => 'Registro histórico'];
        }
        $datos['estado_general'] = $estado;
        $datos['tarjetas'] = $tarjetas;
        $datos['problemas_actuales'] = $problemas;
        $datos['historial'] = $historial;
        // El detalle técnico muestra checks sanitizados; nunca payloads ni excepciones de auditoría.
        $datos['detalle_tecnico'] = ['version' => $datos['version'] ?? '', 'checks' => $tarjetas];

        return $datos;
    }

    private function checks(array $datos, string $nombre = ''): array
    {
        $resultado = [];
        if (isset($datos['estado']) && is_string($datos['estado'])) {
            $resultado[] = ['nombre' => str_replace('_', ' ', $nombre), 'estado' => $datos['estado'], 'mensaje' => $this->seguro((string) ($datos['mensaje'] ?? $datos['version'] ?? ''))];
        } else {
            foreach ($datos as $clave => $valor) {
                if (is_array($valor)) {
                    $resultado = array_merge($resultado, $this->checks($valor, (string) $clave));
                }
            }
        }

        return $resultado;
    }

    private function seguro(string $texto): string
    {
        $seguro = mb_substr($texto, 0, 300);
        if (preg_match('/SQLSTATE|SQL:|Exception|Stack trace|[A-Z]:[\\\\\/]|\/(?:var|home|vendor)\/|password|token|secret/i', $texto)) {
            $seguro = 'No se pudo completar esta comprobación. Requiere revisión técnica.';
        }

        return $seguro;
    }
}
