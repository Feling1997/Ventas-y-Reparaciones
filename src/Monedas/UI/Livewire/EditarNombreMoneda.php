<?php

declare(strict_types=1);

namespace Ventas\Monedas\UI\Livewire;

use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\ConAvisos;
use Ventas\Monedas\Application\ActualizarMoneda;
use Ventas\Monedas\Application\ListarMonedas;
use Ventas\Monedas\Domain\Entidades\Moneda;

/**
 * Mutación real de muestra para la base visual (UI-001): cambia el nombre de una moneda con el caso de uso
 * ActualizarMoneda, pide confirmación en un modal y avisa el resultado con el aviso global.
 * La moneda principal no se puede modificar (regla de ActualizarMoneda): sirve para ver el aviso de error.
 */
final class EditarNombreMoneda extends Component
{
    use ConAvisos;

    public string $monedaId = '';

    public string $nombre = '';

    public bool $confirmando = false;

    public function updatedMonedaId(): void
    {
        $moneda = $this->buscarMoneda((int) $this->monedaId);
        $this->nombre = $moneda?->nombre() ?? '';
        $this->resetValidation();
    }

    public function pedirConfirmacion(): void
    {
        $this->validate([
            'monedaId' => ['required', 'integer', 'min:1'],
            'nombre' => ['required', 'string', 'max:60'],
        ], [], ['monedaId' => 'moneda', 'nombre' => 'nombre']);
        $this->confirmando = true;
    }

    public function cancelar(): void
    {
        $this->confirmando = false;
    }

    public function confirmar(): void
    {
        $id = (int) $this->monedaId;
        $nombre = trim($this->nombre);
        $this->ejecutarConAviso(function () use ($id, $nombre): void {
            $moneda = $this->buscarMoneda($id);

            if ($moneda === null) {
                throw new DomainException('La moneda seleccionada ya no existe.');
            }

            /** @var ActualizarMoneda $actualizar */
            $actualizar = $this->contenedor()->get(ActualizarMoneda::class);
            $actualizar->ejecutar($id, [
                'nombre' => $nombre,
                'codigo' => $moneda->codigo(),
                'simbolo' => $moneda->simbolo(),
                'decimales' => $moneda->decimales(),
                'separador_decimal' => $moneda->separadorDecimal(),
                'separador_miles' => $moneda->separadorMiles(),
                'posicion_simbolo' => $moneda->posicionSimbolo(),
                'valor_conversion' => $moneda->valorConversion(),
                'activa' => $moneda->activa(),
                'es_base' => $moneda->esBase(),
            ]);
        }, 'Nombre de la moneda actualizado correctamente.');
        $this->confirmando = false;
    }

    public function render(): View
    {
        $monedas = [];

        foreach ($this->listar() as $moneda) {
            $monedas[] = [
                'id' => (int) $moneda->id(),
                'etiqueta' => $moneda->nombre() . ' (' . $moneda->codigo() . ')' . ($moneda->esBase() ? ' · principal' : ''),
            ];
        }

        $vista = view('monedas::livewire.editar-nombre-moneda', ['monedas' => $monedas]);

        return $vista;
    }

    /** @return Moneda[] */
    private function listar(): array
    {
        /** @var ListarMonedas $listar */
        $listar = $this->contenedor()->get(ListarMonedas::class);
        $resultado = $listar->ejecutar();

        return $resultado;
    }

    private function buscarMoneda(int $id): ?Moneda
    {
        $encontrada = null;

        foreach ($this->listar() as $moneda) {
            if ($encontrada === null && $moneda->id() === $id) {
                $encontrada = $moneda;
            }
        }

        return $encontrada;
    }

    private function contenedor(): Container
    {
        $contenedor = app(Container::class);

        return $contenedor;
    }
}
