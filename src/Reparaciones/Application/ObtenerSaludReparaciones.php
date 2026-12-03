<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Reparaciones\Domain\Repositorios\AuditoriaReparacionRepository;
use Ventas\Reparaciones\Domain\Servicios\VerificadorSaludReparaciones;

final class ObtenerSaludReparaciones
{
    public function __construct(
        private readonly AuditoriaReparacionRepository $auditoria,
        private readonly VerificadorSaludReparaciones $verificador
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function ejecutar(): array
    {
        $criticos = $this->auditoria->contarPorSeveridad('critico', false);
        $medios = $this->auditoria->contarPorSeveridad('medio', false);
        $bajos = $this->auditoria->contarPorSeveridad('bajo', true);
        $fallidas = $this->auditoria->fallidasRecientes(20);
        $checks = [
            'base_sistema_core' => $this->verificador->verificarBase('sistema_core'),
            'base_sistema_reparaciones' => $this->verificador->verificarBase('sistema_reparaciones'),
            'storage' => $this->verificador->verificarStorage(),
            'cache' => $this->verificador->verificarCache(),
            'configuracion' => $this->verificador->verificarConfiguracion(),
            'migraciones' => $this->verificador->verificarMigraciones(),
        ];
        $resultado = [
            'estado' => $this->estadoGeneral($checks, $criticos),
            'errores_criticos' => $criticos,
            'errores_medios' => $medios,
            'errores_bajos' => $bajos,
            'checks' => $checks,
            'eventos_fallidos' => $fallidas,
        ];

        return $resultado;
    }

    /**
     * @param array<string, array<string, string>> $checks
     */
    private function estadoGeneral(array $checks, int $criticos): string
    {
        $estados = array_column($checks, 'estado');
        $estado = 'OK';

        if ($criticos > 0 || in_array('ERROR', $estados, true)) {
            $estado = 'ERROR';
        } elseif (in_array('WARNING', $estados, true)) {
            $estado = 'WARNING';
        }

        return $estado;
    }
}
