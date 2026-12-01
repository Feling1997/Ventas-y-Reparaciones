<?php

declare(strict_types=1);

namespace Tests\Feature\Monedas;

use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Navegacion\MenuNavegacion;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Excepciones\MonedaBaseInmutable;
use Ventas\Monedas\Domain\Repositorios\CatalogoMonedasRepository;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\UI\Livewire\GestionMonedas;

/**
 * UI-008: pantalla Configuración › Monedas en Livewire, con las mismas acciones que la anterior y sin recargar la página.
 */
final class GestionMonedasLivewireTest extends TestCase
{
    private object $repositorio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repositorio = new class implements MonedaRepository {
            /** @var array<int, Moneda> */
            public array $monedas = [];

            /** @var list<array{string, int, array<string, bool|int|string>}> */
            public array $llamadas = [];

            public function __construct()
            {
                $this->monedas = [
                    1 => new Moneda(1, 'Peso Argentino', 'ARS', '$', 2, ',', '.', 'antes', '1', true, true),
                    2 => new Moneda(2, 'Dólar', 'USD', 'US$', 2, ',', '.', 'antes', '1000.5', true, false),
                    3 => new Moneda(3, 'Real', 'BRL', 'R$', 2, ',', '.', 'antes', '200', false, false),
                ];
            }

            public function listar(): array
            {
                return array_values($this->monedas);
            }

            public function listarActivas(): array
            {
                return array_values(array_filter($this->monedas, static fn (Moneda $moneda): bool => $moneda->activa()));
            }

            public function buscarPorId(int $id): ?Moneda
            {
                return $this->monedas[$id] ?? null;
            }

            public function buscarPorCodigo(string $codigo): ?Moneda
            {
                $encontrada = null;
                foreach ($this->monedas as $moneda) {
                    $encontrada = $moneda->codigo() === $codigo ? $moneda : $encontrada;
                }

                return $encontrada;
            }

            public function obtenerPrincipal(): ?Moneda
            {
                return $this->monedas[1];
            }

            public function crear(array $datos): Moneda
            {
                $this->llamadas[] = ['crear', 0, $datos];
                $id = max(array_keys($this->monedas)) + 1;
                $this->monedas[$id] = $this->desde($id, $datos);

                return $this->monedas[$id];
            }

            public function actualizar(int $id, array $datos): Moneda
            {
                $this->llamadas[] = ['actualizar', $id, $datos];
                $this->monedas[$id] = $this->desde($id, $datos);

                return $this->monedas[$id];
            }

            public function cambiarPrincipal(int $id, array $datos): array
            {
                $this->llamadas[] = ['cambiarPrincipal', $id, $datos];

                return $this->listar();
            }

            /** @param array<string, bool|int|string> $datos */
            private function desde(int $id, array $datos): Moneda
            {
                return new Moneda($id, (string) $datos['nombre'], (string) $datos['codigo'], (string) $datos['simbolo'], (int) $datos['decimales'], (string) $datos['separador_decimal'], (string) $datos['separador_miles'], (string) $datos['posicion_simbolo'], (string) $datos['valor_conversion'], (bool) $datos['activa'], (bool) $datos['es_base']);
            }
        };
        $catalogo = new class implements CatalogoMonedasRepository {
            public function paises(): array
            {
                return [];
            }

            public function monedas(): array
            {
                return [
                    ['nombre' => 'Franco suizo', 'codigo' => 'CHF', 'simbolo' => 'CHF', 'decimales' => 2, 'separador_decimal' => '.', 'separador_miles' => "'", 'posicion_simbolo' => 'antes'],
                    ['nombre' => 'Guaraní', 'codigo' => 'PYG', 'simbolo' => '₲', 'decimales' => 0, 'separador_decimal' => ',', 'separador_miles' => '.', 'posicion_simbolo' => 'antes'],
                ];
            }
        };
        app(Container::class)->instance(MonedaRepository::class, $this->repositorio);
        app(Container::class)->instance(CatalogoMonedasRepository::class, $catalogo);
    }

    public function test_lista_las_monedas_con_la_principal_primero_y_el_valor_formateado(): void
    {
        Livewire::test(GestionMonedas::class)
            ->assertSeeInOrder(['Peso Argentino', 'Dólar', 'Real'])
            ->assertSee('1.000,5')
            ->assertSeeHtml('aria-label="Activar Real"')
            ->assertDontSeeHtml('<script');
    }

    public function test_el_catalogo_sugiere_y_completa_la_nueva_moneda(): void
    {
        Livewire::test(GestionMonedas::class)
            ->call('abrirNueva')
            ->set('busquedaCatalogo', 'guarani')
            ->assertSee('PYG')
            ->assertDontSee('Franco suizo')
            ->call('completarDesdeCatalogo', 'PYG')
            ->assertSet('nueva.nombre', 'Guaraní')
            ->assertSet('nueva.decimales', '0')
            ->assertSet('busquedaCatalogo', 'PYG - Guaraní');
    }

    public function test_crea_una_moneda_por_el_caso_de_uso_y_avisa(): void
    {
        Livewire::test(GestionMonedas::class)
            ->call('abrirNueva')
            ->call('completarDesdeCatalogo', 'CHF')
            ->set('nueva.valor_conversion', '1100,25')
            ->call('crear')
            ->assertHasNoErrors()
            ->assertSet('creando', false)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Moneda creada correctamente.');

        $this->assertSame('crear', $this->repositorio->llamadas[0][0]);
        $this->assertSame('1100.25', $this->repositorio->llamadas[0][2]['valor_conversion']);
        $this->assertFalse($this->repositorio->llamadas[0][2]['es_base']);
    }

    public function test_valida_los_datos_y_el_codigo_repetido(): void
    {
        Livewire::test(GestionMonedas::class)
            ->call('abrirNueva')
            ->set('nueva.codigo', 'usd')
            ->set('nueva.valor_conversion', '-3')
            ->set('nueva.separador_miles', ',')
            ->call('crear')
            ->assertHasErrors(['nueva.nombre', 'nueva.codigo', 'nueva.simbolo', 'nueva.valor_conversion', 'nueva.separador_decimal'])
            ->assertSee('Ya existe una moneda con ese código.')
            ->assertSet('creando', true);

        $this->assertSame([], $this->repositorio->llamadas);
    }

    public function test_edita_una_moneda(): void
    {
        Livewire::test(GestionMonedas::class)
            ->call('editar', 2)
            ->assertSet('edicion.valor_conversion', '1000,5')
            ->assertSeeHtml('data-formulario')
            ->assertSeeHtml('role="dialog"')
            ->set('edicion.simbolo', 'U$S')
            ->call('guardarEdicion')
            ->assertHasNoErrors()
            ->assertSet('editandoId', null)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Moneda actualizada correctamente.');

        $this->assertSame(['actualizar', 2], array_slice($this->repositorio->llamadas[0], 0, 2));
        $this->assertSame('U$S', $this->repositorio->llamadas[0][2]['simbolo']);
        $this->assertSame('1000.5', $this->repositorio->llamadas[0][2]['valor_conversion']);
    }

    public function test_activa_y_desactiva_pero_no_la_principal(): void
    {
        Livewire::test(GestionMonedas::class)
            ->call('alternarActiva', 3)
            ->assertDispatched('aviso', tipo: 'exito')
            ->call('alternarActiva', 1);

        $this->assertCount(1, $this->repositorio->llamadas);
        $this->assertTrue($this->repositorio->llamadas[0][2]['activa']);
        $this->assertTrue($this->repositorio->monedas[3]->activa());
    }

    public function test_cambiar_la_moneda_principal_pide_confirmacion(): void
    {
        $componente = Livewire::test(GestionMonedas::class)
            ->call('editar', 2)
            ->set('edicion.es_base', true)
            ->call('guardarEdicion')
            ->assertSet('confirmandoPrincipal', true)
            ->assertSee('Al cambiar la moneda principal se convertirán todos los costos y precios actuales');

        $this->assertSame([], $this->repositorio->llamadas);

        $componente->call('cancelarPrincipal')
            ->assertSet('confirmandoPrincipal', false)
            ->assertSet('editandoId', 2)
            ->call('guardarEdicion')
            ->call('confirmarPrincipal')
            ->assertSet('editandoId', null)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'La moneda principal fue actualizada. Los costos y precios actuales fueron convertidos correctamente.');

        $this->assertSame(['cambiarPrincipal', 2], array_slice($this->repositorio->llamadas[0], 0, 2));
    }

    public function test_un_error_de_negocio_se_avisa_y_mantiene_la_edicion_abierta(): void
    {
        $repositorio = $this->createMock(MonedaRepository::class);
        $repositorio->method('listar')->willReturn($this->repositorio->listar());
        $repositorio->method('buscarPorId')->willReturnCallback(fn (int $id): ?Moneda => $this->repositorio->buscarPorId($id));
        $repositorio->method('buscarPorCodigo')->willReturn(null);
        $repositorio->method('actualizar')->willThrowException(new MonedaBaseInmutable('No se puede.'));
        app(Container::class)->instance(MonedaRepository::class, $repositorio);

        Livewire::test(GestionMonedas::class)
            ->call('editar', 2)
            ->call('guardarEdicion')
            ->assertHasErrors(['general'])
            ->assertSee('No se puede.')
            ->assertNotDispatched('aviso', tipo: 'error')
            ->assertSet('editandoId', 2);
    }

    public function test_la_ruta_es_livewire_con_el_mismo_uri_nombre_y_permiso(): void
    {
        $ruta = Route::getRoutes()->getByName('configuracion.monedas.index');

        $this->assertNotNull($ruta);
        $this->assertSame('configuracion/monedas', $ruta->uri());
        $this->assertSame('monedas::gestion-monedas', $ruta->getAction('livewire_component'));
        $this->assertContains('Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoSistema:configuracion.monedas', $ruta->gatherMiddleware());
        $this->assertNull(Route::getRoutes()->getByName('configuracion.monedas.store'));
        $this->assertNull(Route::getRoutes()->getByName('configuracion.monedas.update'));
        $this->assertFileDoesNotExist(base_path('src/Monedas/UI/Http/Controllers/MonedasController.php'));
        $this->assertFileDoesNotExist(base_path('src/Monedas/UI/Views/index.blade.php'));
    }

    public function test_el_menu_navega_a_monedas_sin_recargar(): void
    {
        $menu = (new MenuNavegacion())->construir(false, true, static fn (array $accion): bool => true, static fn (string $patron): bool => false);
        $acciones = [];

        foreach ($menu['secciones'] as $seccion) {
            foreach ($seccion['grupos'] as $grupo) {
                foreach ($grupo['acciones'] as $accion) {
                    $acciones[$accion['label']] = $accion['spa'];
                }
            }
        }

        $this->assertTrue($acciones['Monedas']);
        // Nueva venta también es Livewire desde UI-024.
        $this->assertTrue($acciones['Nueva venta']);
        $this->assertStringContainsString("@if (\$accion['spa']) wire:navigate @endif", (string) file_get_contents(base_path('src/Core/UI/Views/layouts/base.blade.php')));
    }
}
