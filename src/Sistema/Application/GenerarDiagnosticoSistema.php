<?php

declare(strict_types=1);

namespace Ventas\Sistema\Application;

use Ventas\Instalacion\Application\VerificarInstalacion;
use Ventas\Reparaciones\Application\ObtenerSaludReparaciones;
use Ventas\Backups\Application\ConsultarEstadoBackups;
use Ventas\Sistema\Domain\Repositorios\EntornoSistema;
use Throwable;

final class GenerarDiagnosticoSistema
{
    public function __construct(
        private readonly VerificarInstalacion $instalacion,
        private readonly ObtenerSaludReparaciones $saludReparaciones,
        private readonly ConsultarEstadoBackups $estadoBackups,
        private readonly PresentarDiagnosticoSistema $presentador,
        private readonly EntornoSistema $entorno,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function ejecutar(): array
    {
        $instalacion = $this->instalacion->ejecutar(false);
        $migraciones = $this->migraciones();
        $instalacion['migraciones'] = $migraciones;
        $backups = $this->backups();
        $salud = $this->salud();
        $sistema = $this->entorno->datosSistema();
        $resultado = [
            'nombre' => $sistema['nombre'],
            'version' => $sistema['version'],
            'estado_general' => 'PENDIENTE',
            'modo' => $sistema['modo'],
            'php' => $instalacion['php'],
            'extensiones' => $instalacion['extensiones'],
            'mariadb' => $instalacion['mariadb'],
            'storage' => $instalacion['storage'],
            'bases' => $instalacion['bases'],
            'migraciones' => $migraciones,
            'backups' => $backups,
            'salud' => $salud,
            'rendimiento' => $this->rendimiento(),
        ];

        // UI-031: con solo Ventas instalado la tabla de auditoría de Reparaciones no existe; el diagnóstico sigue igual.
        try {
            $resultado['incidentes_criticos'] = $this->entorno->incidentesCriticos();
        } catch (Throwable) {
            $resultado['incidentes_criticos'] = [];
        }

        return $this->presentador->ejecutar($resultado);
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function migraciones(): array
    {
        $datos = [
            'sistema_core' => $this->migracionConexion('sistema_core', [
                '2026_06_20_000001_create_core_contactos_table',
            ]),
            'sistema_reparaciones' => $this->migracionConexion('sistema_reparaciones', [
                '2026_06_21_000001_create_reparaciones_estados_table',
                '2026_06_21_000002_create_reparaciones_equipos_table',
                '2026_06_21_000003_create_reparaciones_table',
                '2026_06_21_000004_create_reparaciones_adjuntos_table',
                '2026_06_21_000005_create_reparaciones_tickets_table',
                '2026_06_22_000001_create_configuracion_reparaciones_table',
                '2026_06_22_000002_create_reparaciones_auditoria_table',
                '2026_06_22_000003_add_production_indexes_reparaciones',
                '2026_06_22_000004_add_miniatura_to_reparaciones_adjuntos_table',
            ]),
            'sistema_ventas' => [
                'estado' => 'OK',
                'mensaje' => 'sin migraciones Laravel especificas aun',
                'pendientes' => 0,
            ],
        ];

        return $datos;
    }

    /**
     * @return array<string, mixed>
     */
    /**
     * @param array<int, string> $esperadas
     * @return array<string, mixed>
     */
    private function migracionConexion(string $conexion, array $esperadas): array
    {
        $estado = 'OK';
        $mensaje = 'sin migraciones pendientes';
        $pendientes = 0;

        try {
            $ejecutadas = $this->entorno->migracionesEjecutadas($conexion);
            $faltantes = array_values(array_diff($esperadas, $ejecutadas));
            $pendientes = count($faltantes);
            $estado = $pendientes === 0 ? 'OK' : 'WARNING';
            $mensaje = $pendientes === 0 ? 'sin migraciones pendientes' : 'migraciones pendientes: ' . $pendientes;
        } catch (Throwable $throwable) {
            $estado = 'WARNING';
            $mensaje = $throwable->getMessage();
        }

        return ['estado' => $estado, 'mensaje' => $mensaje, 'pendientes' => $pendientes];
    }

    /**
     * @return array<string, mixed>
     */
    private function backups(): array
    {
        return $this->estadoBackups->ejecutar();
    }

    /**
     * Caché de PHP (OPcache): sin ella cada pantalla tarda varias veces más en cargar.
     *
     * @return array<string, array<string, string>>
     */
    private function rendimiento(): array
    {
        $activa = false;

        try {
            $estado = function_exists('opcache_get_status') ? opcache_get_status(false) : false;
            $activa = is_array($estado) && ($estado['opcache_enabled'] ?? false) === true;
        } catch (Throwable) {
            $activa = false;
        }

        return ['opcache' => ['estado' => $activa ? 'OK' : 'WARNING', 'mensaje' => $activa ? 'Caché de PHP activa' : 'Caché de PHP desactivada']];
    }

    /**
     * @return array<string, mixed>
     */
    private function salud(): array
    {
        $datos = ['estado' => 'WARNING', 'mensaje' => 'salud no disponible'];

        try {
            $datos = $this->saludReparaciones->ejecutar();
        } catch (Throwable $throwable) {
            $datos = ['estado' => 'WARNING', 'mensaje' => $throwable->getMessage()];
        }

        return $datos;
    }

}
