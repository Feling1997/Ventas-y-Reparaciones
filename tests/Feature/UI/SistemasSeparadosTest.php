<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;
use Ventas\Core\Domain\Valores\SistemasInstalados;
use Ventas\Core\UI\Navegacion\ComposicionLayout;
use Ventas\Core\UI\Navegacion\MenuNavegacion;
use Ventas\Reparaciones\UI\Livewire\Inicio as InicioReparaciones;

/**
 * ARQ-010 (DEC-2026-11-30-02): Ventas y Reparaciones son dos sistemas enlazados en UNA base.
 * Cada uno se instala sin el otro, con sus tablas, su configuración y su Inicio.
 */
final class SistemasSeparadosTest extends TestCase
{
    public function test_ninguna_tabla_pertenece_a_dos_sistemas(): void
    {
        $tablas = (array) config('sistemas.tablas');
        $todas = array_merge(...array_values($tablas));

        self::assertSame(['comun', 'ventas', 'reparaciones'], array_keys($tablas));
        self::assertSame(count($todas), count(array_unique($todas)), 'Hay tablas repetidas entre sistemas.');
    }

    public function test_las_conexiones_apuntan_a_una_sola_base(): void
    {
        $base = config('database.connections.mysql.database');

        self::assertSame($base, config('database.connections.sistema_core.database'));
        self::assertSame($base, config('database.connections.sistema_reparaciones.database'));
    }

    public function test_reparaciones_no_depende_de_ventas_ni_ventas_de_reparaciones(): void
    {
        $contextos = (array) config('sistemas.contextos');

        foreach (['reparaciones' => 'ventas', 'ventas' => 'reparaciones'] as $sistema => $otro) {
            $prohibidos = implode('|', array_map('preg_quote', $contextos[$otro]));

            foreach ($contextos[$sistema] as $carpeta) {
                foreach ($this->archivosPhp(base_path('src/' . $carpeta)) as $archivo) {
                    $codigo = (string) file_get_contents($archivo);
                    self::assertDoesNotMatchRegularExpression('/^use Ventas\\\\(' . $prohibidos . ')\\\\/m', $codigo, $archivo . ' usa código de ' . $otro);
                }
            }
        }
    }

    public function test_reparaciones_ya_no_es_una_funcionalidad_de_ventas(): void
    {
        $catalogo = app(\Ventas\Configuracion\Application\EstadoFuncionalidades::class)->catalogo();

        self::assertArrayNotHasKey('reparaciones', $catalogo);
    }

    public function test_con_solo_ventas_las_pantallas_de_reparaciones_no_existen(): void
    {
        $this->app->instance(SistemasInstalados::class, new SistemasInstalados(['ventas']));

        foreach (['/reparaciones', '/reparaciones/inicio', '/equipos', '/contactos', '/reparaciones/1/ticket'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_con_solo_reparaciones_las_pantallas_de_ventas_no_existen(): void
    {
        $this->app->instance(SistemasInstalados::class, new SistemasInstalados(['reparaciones']));

        foreach (['/inicio', '/ventas/nueva', '/productos', '/stock', '/clientes', '/ventas/1/imprimir', '/presupuestos/1/pdf',
            '/configuracion/monedas', '/configuracion/ventas', '/configuracion', '/configuracion/funcionalidades'] as $url) {
            $this->get($url)->assertNotFound();
        }
    }

    public function test_las_pantallas_comunes_siguen_con_un_solo_sistema(): void
    {
        $this->app->instance(SistemasInstalados::class, new SistemasInstalados(['reparaciones']));

        // Siguen existiendo (redirigen al ingreso, piden permiso o se muestran), nunca 404.
        foreach (['/usuarios', '/configuracion/acceso', '/reparaciones/configuracion', '/sistema/diagnostico', '/backups'] as $url) {
            self::assertNotSame(404, $this->get($url)->getStatusCode(), $url);
        }
    }

    public function test_las_pantallas_comunes_quedan_en_el_sistema_desde_el_que_se_entro(): void
    {
        $this->app->instance(SistemasInstalados::class, new SistemasInstalados(['ventas', 'reparaciones']));

        // Entrar a Reparaciones lo recuerda; Usuarios, Acceso, Diagnóstico y Backups siguen en Reparaciones.
        self::assertSame('reparaciones', $this->sistemaDelLayout('/reparaciones'));
        self::assertSame('reparaciones', session('sistema_activo'));

        foreach (['/usuarios', '/configuracion/acceso', '/sistema/diagnostico', '/backups'] as $url) {
            self::assertSame('reparaciones', $this->sistemaDelLayout($url), $url);
        }

        // Una pantalla de Ventas vuelve a Ventas y las comunes la siguen.
        self::assertSame('ventas', $this->sistemaDelLayout('/productos'));
        self::assertSame('ventas', $this->sistemaDelLayout('/usuarios'));
    }

    public function test_con_solo_reparaciones_las_comunes_muestran_reparaciones(): void
    {
        $this->app->instance(SistemasInstalados::class, new SistemasInstalados(['reparaciones']));
        session(['sistema_activo' => 'ventas']);

        self::assertSame('reparaciones', $this->sistemaDelLayout('/usuarios'));
        self::assertSame('reparaciones', $this->sistemaDelLayout('/backups'));
    }

    public function test_configuracion_de_reparaciones_sin_monedas_y_sin_funcionalidades(): void
    {
        $todo = static fn (array $accion): bool => true;
        $nada = static fn (string $patron): bool => false;
        $menu = new MenuNavegacion();
        $etiquetas = static function (array $navegacion, string $id): array {
            $lista = [];

            foreach ($navegacion['secciones'] as $seccion) {
                foreach ($seccion['id'] === $id ? $seccion['grupos'] : [] as $grupo) {
                    $lista = array_merge($lista, array_column($grupo['acciones'], 'label'));
                }
            }

            return $lista;
        };

        self::assertSame(['Usuarios', 'Acceso', 'Datos del negocio'], $etiquetas($menu->construir(true, true, $todo, $nada), 'configuracion-reparaciones'));
        self::assertNotContains('Funcionalidades', $etiquetas($menu->construir(false, true, $todo, $nada), 'configuracion'));
    }

    public function test_el_inicio_de_reparaciones_dibuja_sus_bloques(): void
    {
        Livewire::test(InicioReparaciones::class)
            ->assertSee('Reparaciones activas por estado')
            ->assertSee('Últimos ingresos')
            ->assertSee('En reparación');
    }

    /** Sistema con el que el layout dibuja el menú al abrir la URL indicada. */
    private function sistemaDelLayout(string $url): string
    {
        $this->app->instance('request', Request::create($url));
        $datos = [];
        $vista = Mockery::mock(View::class);
        $vista->shouldReceive('with')->andReturnUsing(function (array $valores) use (&$datos, $vista) {
            $datos = $valores;

            return $vista;
        });
        app(ComposicionLayout::class)->compose($vista);
        $sistema = (string) ($datos['sistemaActivo'] ?? '');

        return $sistema;
    }

    /** @return list<string> */
    private function archivosPhp(string $carpeta): array
    {
        $archivos = [];

        if (is_dir($carpeta)) {
            $iterador = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($carpeta, \FilesystemIterator::SKIP_DOTS));

            foreach ($iterador as $archivo) {
                if ($archivo->isFile() && str_ends_with($archivo->getFilename(), '.php')) {
                    $archivos[] = $archivo->getPathname();
                }
            }
        }

        return $archivos;
    }
}
