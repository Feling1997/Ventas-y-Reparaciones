<?php

declare(strict_types=1);

namespace Ventas\Instalacion\Application;

use Ventas\Instalacion\Domain\Repositorios\EntornoInstalacion;

final class GuardarModoReparaciones
{
    public function __construct(private readonly EntornoInstalacion $entorno)
    {
    }

    /**
     * @return array<string, mixed>
     */
    public function ejecutar(string $modo): array
    {
        $modoFinal = 'laravel';
        $ruta = $this->entorno->guardarModoReparaciones((string) json_encode(['modo' => $modoFinal, 'fecha' => date('c')], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $resultado = ['ok' => true, 'modo' => $modoFinal, 'ruta' => $ruta];

        return $resultado;
    }
}
