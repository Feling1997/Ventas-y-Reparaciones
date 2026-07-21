<?php

declare(strict_types=1);

namespace Ventas\Clientes\Application;

use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Clientes\Domain\Excepciones\ClienteNoEncontradoException;
use Ventas\Clientes\Domain\Excepciones\ClienteProtegidoException;
use Ventas\Clientes\Domain\Excepciones\DocumentoClienteDuplicadoException;
use Ventas\Clientes\Domain\Repositorios\ClienteRepository;

final class ActualizarCliente
{
    public function __construct(private readonly ClienteRepository $clienteRepository) {}

    public function ejecutar(Cliente $cliente): void
    {
        $id = (int) $cliente->id();
        $existente = $this->clienteRepository->buscarPorId($id);
        $documento = $cliente->numeroDocumentoNormalizado();

        if ($existente === null) {
            throw new ClienteNoEncontradoException('Cliente no encontrado.');
        }

        if (! $existente->puedeEditarse()) {
            throw new ClienteProtegidoException('Consumidor Final sólo puede desactivarse mediante una marca del sistema.');
        }

        if ($documento !== null && $this->clienteRepository->existeDocumento($documento, $id)) {
            throw new DocumentoClienteDuplicadoException('Ya existe un cliente con ese documento.');
        }

        $this->clienteRepository->actualizar($cliente);
    }
}
