<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/** Pie de las listas con números de página (pedido 2026-12-01 17:08): primera, última, las dos cercanas a cada lado y «…». */
final class PaginacionNumeradaTest extends TestCase
{
    public function test_muestra_las_paginas_cercanas_y_los_saltos(): void
    {
        $html = Blade::render('<x-ui.paginacion :pagina="40" :paginas="152" />');

        $this->assertStringContainsString('Página 40 de 152', $html);
        $this->assertStringContainsString('wire:click="previousPage"', $html);
        $this->assertStringContainsString('wire:click="nextPage"', $html);

        foreach ([1, 38, 39, 41, 42, 152] as $numero) {
            $this->assertStringContainsString('wire:click="gotoPage(' . $numero . ')"', $html);
        }

        $this->assertStringNotContainsString('wire:click="gotoPage(37)"', $html);
        $this->assertStringNotContainsString('wire:click="gotoPage(40)"', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
        $this->assertSame(2, substr_count($html, '…'));
    }

    public function test_sin_saltos_cuando_las_paginas_son_pocas(): void
    {
        $html = Blade::render('<x-ui.paginacion :pagina="2" :paginas="4" />');

        $this->assertStringNotContainsString('…', $html);
        $this->assertStringContainsString('wire:click="gotoPage(4)"', $html);
    }

    public function test_el_pie_puede_llevar_los_totales_de_la_lista(): void
    {
        $con = Blade::render('<x-ui.paginacion :pagina="1" :paginas="3"><p>Total 10</p></x-ui.paginacion>');
        $sin = Blade::render('<x-ui.paginacion :pagina="1" :paginas="3" />');

        $this->assertStringContainsString('<p>Total 10</p>', $con);
        $this->assertStringNotContainsString('Total 10', $sin);
    }
}
