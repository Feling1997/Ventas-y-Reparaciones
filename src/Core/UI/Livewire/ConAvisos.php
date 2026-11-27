<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Livewire;

use DomainException;
use Illuminate\Database\QueryException;
use InvalidArgumentException;
use PDOException;
use Throwable;

/**
 * Ejecuta una mutación y avisa el resultado al aviso global (UI-001).
 * El éxito se avisa solo si la operación terminó sin excepción, para no dar falsos positivos.
 * Las reglas de negocio (DomainException, InvalidArgumentException) muestran su propio mensaje;
 * $mensajesVisibles agrega otras clases cuyo mensaje es para el usuario (por ejemplo RuntimeException de un caso de uso);
 * los errores de base de datos nunca muestran su mensaje. Cualquier otro error se registra y muestra un mensaje genérico.
 */
trait ConAvisos
{
    /** @param list<class-string<Throwable>> $mensajesVisibles */
    protected function ejecutarConAviso(callable $operacion, string $mensajeExito, array $mensajesVisibles = []): bool
    {
        $exito = false;

        try {
            $operacion();
            $this->dispatch('aviso', tipo: 'exito', mensaje: $mensajeExito);
            $exito = true;
        } catch (DomainException|InvalidArgumentException $excepcion) {
            $this->dispatch('aviso', tipo: 'error', mensaje: $excepcion->getMessage());
        } catch (Throwable $excepcion) {
            $visible = ! $excepcion instanceof PDOException && ! $excepcion instanceof QueryException;
            $esperada = false;

            foreach ($mensajesVisibles as $clase) {
                $esperada = $esperada || ($visible && $excepcion instanceof $clase);
            }

            if (! $esperada) {
                report($excepcion);
            }

            $this->dispatch('aviso', tipo: 'error', mensaje: $esperada ? $excepcion->getMessage() : 'No se pudo completar la operación. No se guardó ningún cambio.');
        }

        return $exito;
    }
}
