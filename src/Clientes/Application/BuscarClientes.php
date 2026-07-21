<?php

declare(strict_types=1);

namespace Ventas\Clientes\Application;

use Ventas\Clientes\Domain\Repositorios\ClienteRepository;

final class BuscarClientes
{
    public function __construct(private readonly ClienteRepository $clienteRepository) {}

    public function ejecutar(string $texto, int $limite = 20): array
    {
        $clientes = $this->clienteRepository->buscar($texto, $limite);

        return $clientes;
    }
}
