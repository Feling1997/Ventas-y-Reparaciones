<?php

declare(strict_types=1);

namespace Ventas\Configuracion\Application;

use RuntimeException;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Core\Usuarios\Application\VerificarUsuarioSistema;

final class ActualizarConfiguracionInstalacion
{
    public function __construct(
        private readonly ConfiguracionRepository $configuracionRepository,
        private readonly EstadoFuncionalidades $estadoFuncionalidades,
        private readonly ValidarCambioStockGeneral $validarCambioStockGeneral,
        private readonly VerificarUsuarioSistema $verificarUsuarioSistema
    ) {
    }

    /** @param array<string, mixed> $entrada */
    public function ejecutar(array $entrada, int $actorId): bool
    {
        if (! $this->verificarUsuarioSistema->ejecutar($actorId)) {
            throw new RuntimeException('Sólo el usuario Sistema puede modificar esta configuración.');
        }

        $funcionalidades = (array) ($entrada['funcionalidades'] ?? []);
        $stockGeneralHabilitado = ! empty($funcionalidades['stock'])
            && ! empty($funcionalidades['stock_general']);
        $this->validarCambioStockGeneral->ejecutar($stockGeneralHabilitado);
        $datos = $this->estadoFuncionalidades->datosPersistibles($funcionalidades);
        $guardado = $this->configuracionRepository->guardar($datos);

        if (! $guardado) {
            throw new RuntimeException('No se pudo guardar la configuración de la instalación.');
        }

        return $guardado;
    }
}
