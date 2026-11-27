<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Application;

use Ventas\Core\Contactos\Domain\Entidades\Contacto;
use Ventas\Core\Contactos\Domain\Repositorios\ContactoRepository;

final class AutocompletarContactosReparacion
{
    public function __construct(private readonly ContactoRepository $contactos)
    {
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function ejecutar(string $texto): array
    {
        $agrupados = [];

        foreach ($this->contactos->autocompletar($texto) as $contacto) {
            $nombreCompleto = $this->normalizarNombre($contacto);
            $clave = $this->clavePersona($contacto, $nombreCompleto);

            if ($nombreCompleto !== '' && (!isset($agrupados[$clave]) || $this->esMasReciente($contacto, $agrupados[$clave]))) {
                $agrupados[$clave] = $this->serializar($contacto);
            }
        }

        $resultados = array_slice(array_values($agrupados), 0, 20);

        return $resultados;
    }

    private function normalizarNombre(Contacto $contacto): string
    {
        $nombre = trim($contacto->nombre() . ' ' . ($contacto->apellido() ?? ''));
        $normalizado = mb_strtolower((string) preg_replace('/\s+/u', ' ', $nombre));

        return $normalizado;
    }

    private function clavePersona(Contacto $contacto, string $nombreCompleto): string
    {
        $documento = preg_replace('/\s+/u', '', mb_strtolower(trim((string) ($contacto->documento() ?? '')))) ?? '';
        $clave = $nombreCompleto;

        if ($documento !== '') {
            $clave .= '|documento:' . $documento;
        }

        return $clave;
    }

    /** @param array<string, mixed> $actual */
    private function esMasReciente(Contacto $candidato, array $actual): bool
    {
        $fechaCandidato = $candidato->actualizadoEn() ?? $candidato->creadoEn() ?? '';
        $fechaActual = (string) ($actual['actualizado_en'] ?? $actual['creado_en'] ?? '');
        $masReciente = $fechaCandidato > $fechaActual;

        if ($fechaCandidato === $fechaActual) {
            $masReciente = (int) ($candidato->id() ?? 0) > (int) ($actual['id'] ?? 0);
        }

        return $masReciente;
    }

    /** @return array<string, mixed> */
    private function serializar(Contacto $contacto): array
    {
        $resultado = [
            'id' => $contacto->id(),
            'nombre' => $contacto->nombre(),
            'apellido' => $contacto->apellido(),
            'telefono' => $contacto->telefono(),
            'documento' => $contacto->documento(),

            'creado_en' => $contacto->creadoEn(),
            'actualizado_en' => $contacto->actualizadoEn(),
        ];

        return $resultado;
    }
}
