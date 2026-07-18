<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Core\Contactos\Domain\Repositorios\ContactoRepository;

final class OcultarContactoSugerenciaReparacion
{
    public function __construct(private readonly ContactoRepository $contactos)
    {
    }

    /** @return array{ok: bool, mensaje: string} */
    public function ejecutar(int $contactoId): array
    {
        $contacto = $contactoId > 0 ? $this->contactos->buscarPorId($contactoId) : null;
        $ocultado = false;

        if ($contacto !== null && $contacto->id() !== null) {
            $ocultado = $this->contactos->desactivar($contacto->id());
        }

        $resultado = [
            'ok' => $ocultado,
            'mensaje' => $ocultado ? 'Sugerencia ocultada correctamente.' : 'No se pudo ocultar la sugerencia.',
        ];

        return $resultado;
    }
}
