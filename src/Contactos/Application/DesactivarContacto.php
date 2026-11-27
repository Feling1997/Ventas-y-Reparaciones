<?php

declare(strict_types=1);

namespace Ventas\Contactos\Application;

use Ventas\Contactos\Domain\Repositorios\ContactoRepository;

final class DesactivarContacto
{
    public function __construct(private readonly ContactoRepository $contactoRepository)
    {
    }

    public function ejecutar(int $id): bool
    {
        $desactivado = $this->contactoRepository->desactivar($id);

        return $desactivado;
    }
}
