<?php

declare(strict_types=1);

namespace Ventas\Productos\Application;

use Ventas\Productos\Domain\Repositorios\ProductoRepository;

final class EliminarProducto
{
    public function __construct(private readonly ProductoRepository $productoRepository)
    {
    }

    /**
     * @return array{eliminado: bool, protegido: bool, encontrado: bool}
     */
    public function ejecutar(int $id): array
    {
        $encontrado = $this->productoRepository->buscarPorId($id) !== null;
        $protegido = $encontrado && $this->productoRepository->tieneHistorialAsociado($id);
        $eliminado = false;

        if ($encontrado && ! $protegido) {
            $eliminado = $this->productoRepository->eliminar($id);
        }

        return [
            'eliminado' => $eliminado,
            'protegido' => $protegido,
            'encontrado' => $encontrado,
        ];
    }
}
