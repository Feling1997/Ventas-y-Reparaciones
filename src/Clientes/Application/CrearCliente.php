<?php

declare(strict_types=1);

namespace Ventas\Clientes\Application;

use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Clientes\Domain\Excepciones\DocumentoClienteDuplicadoException;
use Ventas\Clientes\Domain\Repositorios\ClienteRepository;

final class CrearCliente
{
    public function __construct(private readonly ClienteRepository $clienteRepository) {}

    public function ejecutar(Cliente $cliente): Cliente
    {
        $documento = $cliente->numeroDocumentoNormalizado();

        if ($documento !== null && $this->clienteRepository->existeDocumento($documento)) {
            throw new DocumentoClienteDuplicadoException('Ya existe un cliente con ese documento.');
        }

        $clienteGuardado = $this->clienteRepository->guardar($cliente);

        return $clienteGuardado;
    }
}
