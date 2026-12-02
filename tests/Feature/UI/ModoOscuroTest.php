<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Usuarios\Application\CambiarTemaUsuario;
use Ventas\Usuarios\Application\ObtenerTemaUsuario;
use Ventas\Usuarios\UI\Livewire\Tema;

/** UI-040 / DEC-2026-12-01-03: modo oscuro con botón luna/sol, guardado por usuario. */
final class ModoOscuroTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    protected $connectionsToTransact = ['mysql', 'sistema_core'];

    public function test_la_columna_del_tema_existe(): void
    {
        $this->assertTrue(Schema::connection('sistema_core')->hasColumn('usuarios', 'tema_oscuro'));
    }

    public function test_el_boton_cambia_y_guarda_el_tema_del_usuario(): void
    {
        $id = (int) DB::connection('sistema_core')->table('usuarios')->value('id');
        $this->assertGreaterThan(0, $id, 'Hace falta al menos un usuario en la base.');
        DB::connection('sistema_core')->table('usuarios')->where('id', $id)->update(['tema_oscuro' => false]);
        session(['usuario_logueado' => ['id' => $id]]);

        Livewire::test(Tema::class, ['oscuro' => false])
            ->assertSee('Usar modo oscuro')
            ->call('cambiar')
            ->assertSet('oscuro', true)
            ->assertSee('Usar modo claro');

        $this->assertTrue(app(ObtenerTemaUsuario::class)->ejecutar($id));
        $this->assertTrue(app(CambiarTemaUsuario::class)->ejecutar($id, false));
        $this->assertFalse(app(ObtenerTemaUsuario::class)->ejecutar($id));
    }

    public function test_el_layout_y_el_tema_estan_preparados(): void
    {
        $layout = (string) file_get_contents(base_path('src/Core/UI/Views/layouts/base.blade.php'));
        $css = (string) file_get_contents(resource_path('css/app.css'));
        $vista = (string) file_get_contents(base_path('src/Usuarios/UI/Views/livewire/tema.blade.php'));

        $this->assertStringContainsString("'dark' => \$temaOscuro ?? false", $layout);
        $this->assertStringContainsString('tema-fijo', $layout);
        $this->assertStringContainsString('<livewire:usuarios::tema', $layout);
        $this->assertStringContainsString('.dark {', $css);
        $this->assertStringContainsString('color-scheme: dark', $css);
        $this->assertStringContainsString("classList.toggle('dark', \$wire.oscuro)", $vista);
    }
}
