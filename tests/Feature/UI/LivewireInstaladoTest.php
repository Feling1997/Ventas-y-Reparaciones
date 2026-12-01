<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Composer\InstalledVersions;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Sistema\UI\Livewire\PruebaLivewire;

/**
 * UI-005: Livewire 4 instalado, registrado desde src/<Contexto>/UI y cargado en el layout.
 */
final class LivewireInstaladoTest extends TestCase
{
    public function test_la_version_instalada_es_livewire_4(): void
    {
        $version = (string) InstalledVersions::getVersion('livewire/livewire');

        $this->assertStringStartsWith('4.', $version);
    }

    public function test_el_componente_de_prueba_renderiza_y_responde_a_una_accion(): void
    {
        Livewire::test(PruebaLivewire::class)
            ->assertSet('contador', 0)
            ->call('incrementar')
            ->assertSet('contador', 1)
            ->assertSee('Sumar uno');
    }

    public function test_el_componente_se_resuelve_por_el_namespace_de_su_contexto(): void
    {
        Livewire::test('sistema::prueba-livewire')->assertSet('contador', 0);
    }

    public function test_el_layout_carga_los_recursos_de_livewire(): void
    {
        $layout = (string) file_get_contents(base_path('src/Core/UI/Views/layouts/base.blade.php'));

        $this->assertStringContainsString('@livewireStyles', $layout);
        $this->assertStringContainsString('@livewireScripts', $layout);
    }
}
