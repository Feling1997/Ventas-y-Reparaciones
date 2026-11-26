<?php

declare(strict_types=1);

namespace Ventas\Importacion\Application;

use Ventas\Importacion\Domain\Repositorios\ImportacionExcelRepository;

final class AnalizarImportacionProductos
{
    public function __construct(
        private readonly ImportacionExcelRepository $repository,
        private readonly PrepararImportacionMonetaria $prepararImportacionMonetaria
    ) {
    }

    public function ejecutar(string $ruta, int $indiceHoja): array
    {
        $resultado = $this->repository->analizar($ruta, $indiceHoja);
        $resultado = $this->prepararImportacionMonetaria->ejecutar($resultado);

        return $resultado;
    }
}
