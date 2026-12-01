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
 *
 * Formularios (pedido del 2026-12-01): con $campoError el error NO es un aviso flotante sino un mensaje en rojo en el
 * formulario. $campoError es el campo donde se muestra ('general' = debajo de los campos, con x-ui.error-general) o una
 * lista «palabra del mensaje => campo», con '*' para lo que no coincide. Los avisos flotantes quedan para lo confirmado.
 */
trait ConAvisos
{
    /**
     * @param list<class-string<Throwable>> $mensajesVisibles
     * @param string|array<string, string>|null $campoError
     */
    protected function ejecutarConAviso(callable $operacion, string $mensajeExito, array $mensajesVisibles = [], string|array|null $campoError = null): bool
    {
        $exito = false;

        if ($campoError !== null) {
            $this->resetErrorBag(array_values((array) $campoError));
        }

        try {
            $operacion();
            $this->dispatch('aviso', tipo: 'exito', mensaje: $mensajeExito);
            $exito = true;
        } catch (DomainException|InvalidArgumentException $excepcion) {
            $this->avisarError($excepcion->getMessage(), $campoError);
        } catch (Throwable $excepcion) {
            $visible = ! $excepcion instanceof PDOException && ! $excepcion instanceof QueryException;
            $esperada = false;

            foreach ($mensajesVisibles as $clase) {
                $esperada = $esperada || ($visible && $excepcion instanceof $clase);
            }

            if (! $esperada) {
                report($excepcion);
            }

            $this->avisarError($esperada ? $excepcion->getMessage() : 'No se pudo completar la operación. No se guardó ningún cambio.', $campoError);
        }

        return $exito;
    }

    /** @param string|array<string, string>|null $campoError */
    private function avisarError(string $mensaje, string|array|null $campoError): void
    {
        if ($campoError === null) {
            $this->dispatch('aviso', tipo: 'error', mensaje: $mensaje);
        } else {
            $this->addError($this->campoDelError($mensaje, $campoError), $mensaje);
        }
    }

    /** @param string|array<string, string> $campoError */
    private function campoDelError(string $mensaje, string|array $campoError): string
    {
        $campo = is_string($campoError) ? $campoError : ($campoError['*'] ?? 'general');
        $texto = mb_strtolower(strtr($mensaje, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u']));
        $elegido = false;

        foreach (is_array($campoError) ? $campoError : [] as $palabra => $destino) {
            if (! $elegido && $palabra !== '*' && str_contains($texto, $palabra)) {
                $campo = $destino;
                $elegido = true;
            }
        }

        return $campo;
    }
}
