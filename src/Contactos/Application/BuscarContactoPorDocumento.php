<?php

declare(strict_types=1);

namespace Ventas\Contactos\Application;

use Ventas\Contactos\Domain\Entidades\Contacto;
use Ventas\Contactos\Domain\Repositorios\ContactoRepository;

final class BuscarContactoPorDocumento
{
    public function __construct(private readonly ContactoRepository $contactoRepository)
    {
    }

    public function ejecutar(string $documento): ?Contacto
    {
        $contacto = $this->contactoRepository->buscarPorDocumento($documento);

        return $contacto;
    }
}
