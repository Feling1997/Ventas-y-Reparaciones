<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Tests\TestCase;

/** UI-041 (DEC-2026-11-30-01): las listas se manejan como el explorador de Windows. */
final class ListasComoExploradorTest extends TestCase
{
    public function test_las_tablas_de_listado_marcan_filas_y_buscan_por_letra(): void
    {
        $tabla = (string) file_get_contents(base_path('src/Core/UI/Views/components/ui/tabla.blade.php'));
        $layout = (string) file_get_contents(base_path('src/Core/UI/Views/layouts/base.blade.php'));
        $css = (string) file_get_contents(resource_path('css/app.css'));

        $this->assertStringContainsString('data-lista="{{ $titulo }}"', $tabla);
        $this->assertStringContainsString('x-on:click="clicLista($event)"', $tabla);
        $this->assertStringContainsString('x-on:keydown="teclaLista($event)"', $tabla);

        foreach (['clicLista(e)', 'teclaLista(e)', 'marcar(fila', 'filaInicial(tabla)', 'columnaNombre(tabla', "Livewire.hook('commit'"] as $parte) {
            $this->assertStringContainsString($parte, $layout);
        }

        $this->assertStringContainsString('tr.fila-marcada', $css);
    }

    public function test_reparaciones_y_equipos_buscan_por_letra_en_todas_las_paginas(): void
    {
        $pantallas = [
            'Reparaciones/UI/Livewire/Reparaciones.php' => 'Reparaciones/UI/Views/livewire/reparaciones.blade.php',
            'Reparaciones/UI/Livewire/Equipos.php' => 'Reparaciones/UI/Views/livewire/equipos.blade.php',
        ];

        foreach ($pantallas as $componente => $vista) {
            $this->assertStringContainsString('use ConBusquedaPorLetra;', (string) file_get_contents(base_path('src/' . $componente)));
            $this->assertStringContainsString('aplicarLetra(', (string) file_get_contents(base_path('src/' . $componente)));
            $this->assertMatchesRegularExpression('/<x-ui\.tabla titulo="[^"]+" por-letra>/', (string) file_get_contents(base_path('src/' . $vista)));
        }
    }
}
