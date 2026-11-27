<?php

declare(strict_types=1);

namespace Ventas\Contactos\Application;

use Ventas\Contactos\Domain\Entidades\Contacto;
use Ventas\Contactos\Domain\Repositorios\ContactoRepository;

final class BuscarContactoPorTelefono
{
    public function __construct(private readonly ContactoRepository $contactoRepository)
    {
    }

    public function ejecutar(string $telefono): ?Contacto
    {
        $contacto = $this->contactoRepository->buscarPorTelefono($telefono);

        return $contacto;
    }
}
