<?php

declare(strict_types=1);

namespace Ventas\Contactos\Application;

use Ventas\Contactos\Domain\Entidades\Contacto;
use Ventas\Contactos\Domain\Repositorios\ContactoRepository;

final class BuscarContacto
{
    public function __construct(private readonly ContactoRepository $contactoRepository)
    {
    }

    public function ejecutar(int $id): ?Contacto
    {
        $contacto = $this->contactoRepository->buscarPorId($id);

        return $contacto;
    }
}
