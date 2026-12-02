<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Tests\TestCase;
use Ventas\Core\UI\Livewire\ConBusquedaPorLetra;

/** UI-041: búsqueda por letra en todas las páginas, también con letras seguidas que llegan antes de la respuesta anterior. */
final class BusquedaPorLetraTest extends TestCase
{
    private const FILAS = ['Lentejas', 'Mani', 'Vidrio', 'Yerba 1', 'Yerba 2', 'Yerba 3', 'Zapallo'];

    public function test_una_letra_va_a_la_primera_fila_que_empieza_asi(): void
    {
        $lista = $this->lista();
        $lista->irALetra('y', 0);
        $lista->probar(self::FILAS);

        $this->assertSame([2, 1], [$lista->paginaActual, $lista->marcada]);
    }

    public function test_la_misma_letra_repetida_pasa_a_la_siguiente(): void
    {
        $lista = $this->lista();
        $lista->irALetra('y', 0);
        $lista->probar(self::FILAS);
        $lista->irALetra('y', 1, true);
        $lista->probar(self::FILAS);

        $this->assertSame([3, 0], [$lista->paginaActual, $lista->marcada]);
    }

    public function test_letras_seguidas_siguen_desde_la_fila_encontrada_aunque_el_navegador_mande_la_fila_vieja(): void
    {
        $lista = $this->lista();
        $lista->irALetra('y', 0);
        $lista->probar(self::FILAS);
        // «e» salió antes de que se marcara «Yerba 1»: el navegador manda todavía la fila 0 de la página vieja.
        $lista->irALetra('ye', 2);
        $lista->probar(self::FILAS);

        $this->assertSame([2, 1], [$lista->paginaActual, $lista->marcada]);
    }

    private function lista(): object
    {
        $lista = new class
        {
            use ConBusquedaPorLetra;

            public int $paginaActual = 1;

            public ?int $marcada = null;

            /** @param array<int, string> $filas */
            public function probar(array $filas): void
            {
                $this->aplicarLetra($filas, static fn (string $fila): string => $fila);
            }

            public function getPage(): int
            {
                return $this->paginaActual;
            }

            public function setPage(int $pagina): void
            {
                $this->paginaActual = $pagina;
            }

            public function porPaginaValido(): int
            {
                return 2;
            }

            public function dispatch(string $evento, int $indice): void
            {
                $this->marcada = $indice;
            }
        };

        return $lista;
    }
}
