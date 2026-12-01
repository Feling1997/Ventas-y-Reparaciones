<?php

declare(strict_types=1);

namespace Ventas\Auth\Application;

use Ventas\Core\Domain\Valores\SistemasInstalados;

/**
 * Pantalla que se abre al entrar: el Inicio del sistema principal instalado, el de Ventas o el de Reparaciones
 * si solo está ese (ARQ-010). UI-031: el usuario técnico «sistema» también va al Inicio (Funcionalidades salió del menú).
 */
final class ResolverRutaInicial
{
    public function __construct(private readonly SistemasInstalados $sistemas)
    {
    }

    /** @param array<string, mixed> $usuario */
    public function ejecutar(array $usuario): string
    {
        $ruta = $this->sistemas->rutaInicio();

        return $ruta;
    }
}
