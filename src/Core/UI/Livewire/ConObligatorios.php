<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Livewire;

/**
 * Campos obligatorios en pantallas Livewire (pedido del 2026-11-30): cada campo vacío queda marcado en rojo
 * con «Completá este campo.» debajo, sin aviso flotante. Se usa al empezar a guardar, antes del caso de uso.
 */
trait ConObligatorios
{
    /** @param list<string> $campos rutas de propiedades, por ejemplo 'formulario.nombre' */
    protected function completos(array $campos): bool
    {
        $completos = true;

        foreach ($campos as $campo) {
            $valor = data_get($this, $campo);
            $vacio = is_string($valor) ? trim($valor) === '' : ($valor === null || $valor === []);

            if ($vacio) {
                $this->addError($campo, 'Completá este campo.');
                $completos = false;
            }
        }

        return $completos;
    }
}
