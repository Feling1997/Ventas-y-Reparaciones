<?php

declare(strict_types=1);

namespace Ventas\Core\UI\Livewire;

use Livewire\Attributes\Locked;

/**
 * Listas como el explorador de Windows en todas las páginas (UI-041, pedido 2026-12-01 16:52): al tocar letras sobre una
 * fila, busca en la lista completa (con el mismo orden y filtros que se ven) la primera fila cuya descripción empieza con
 * lo escrito, a partir de la actual (la misma letra repetida pasa a la siguiente), va a su página y la marca.
 * Lo llama el teclado del layout cuando la tabla tiene «por-letra». Requiere ConPorPagina y WithPagination.
 * En render(), antes de calcular la página: $this->aplicarLetra($todas, fn ($fila): string => descripción).
 * Letras seguidas («ye»): cada una sale antes de que vuelva la respuesta de la anterior, así que la fila que manda el
 * navegador puede ser la vieja; si el texto continúa el anterior, se busca desde la fila que encontró el anterior.
 */
trait ConBusquedaPorLetra
{
    /** @var array{texto?: string, indice?: int, siguiente?: bool} */
    private array $pedidoLetra = [];

    #[Locked]
    public string $letraPrevia = '';

    #[Locked]
    public int $letraPosicion = 0;

    public function irALetra(string $texto, int $indiceEnPagina = 0, bool $siguiente = false): void
    {
        $comparable = self::textoComparable($texto);
        $continua = ! $siguiente && $this->letraPrevia !== '' && mb_strlen($comparable) > mb_strlen($this->letraPrevia)
            && str_starts_with($comparable, $this->letraPrevia);
        $this->pedidoLetra = [
            'texto' => $comparable,
            'indice' => $continua
                ? $this->letraPosicion
                : max(0, ((int) $this->getPage() - 1) * $this->porPaginaValido() + max(0, $indiceEnPagina)),
            'siguiente' => $siguiente,
        ];
    }

    protected function hayPedidoLetra(): bool
    {
        $hay = ($this->pedidoLetra['texto'] ?? '') !== '';

        return $hay;
    }

    /**
     * @param  array<int, mixed>  $filas  todas las filas, en el orden en que se ven
     * @param  callable(mixed): string  $descripcion
     */
    protected function aplicarLetra(array $filas, callable $descripcion): void
    {
        if ($this->hayPedidoLetra() && $filas !== []) {
            $filas = array_values($filas);
            $total = count($filas);
            $desde = min($total - 1, (int) $this->pedidoLetra['indice']) + ($this->pedidoLetra['siguiente'] ? 1 : 0);
            $encontrada = null;

            for ($paso = 0; $paso < $total && $encontrada === null; $paso++) {
                $posicion = ($desde + $paso) % $total;

                if (str_starts_with(self::textoComparable($descripcion($filas[$posicion])), (string) $this->pedidoLetra['texto'])) {
                    $encontrada = $posicion;
                }
            }

            $this->letraPrevia = (string) $this->pedidoLetra['texto'];

            if ($encontrada !== null) {
                $this->letraPosicion = $encontrada;
                $porPagina = $this->porPaginaValido();
                $this->setPage(intdiv($encontrada, $porPagina) + 1);
                $this->dispatch('marcar-fila', indice: $encontrada % $porPagina);
            }
        }

        $this->pedidoLetra = [];
    }

    private static function textoComparable(string $texto): string
    {
        $comparable = strtr(mb_strtolower(trim($texto)), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'à' => 'a', 'è' => 'e']);

        return $comparable;
    }
}
