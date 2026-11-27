<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use App\Providers\UiServiceProvider;
use DomainException;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\UI\Livewire\EditarNombreMoneda;
use Ventas\Monedas\UI\Livewire\Nombres;

/**
 * UI-002: vistas, componentes Livewire y rutas registrados por contexto desde src/<Contexto>/UI. Piloto: Monedas.
 */
final class RegistroUiPorContextoTest extends TestCase
{
    public function test_cada_contexto_registra_su_namespace_livewire(): void
    {
        $finder = app('livewire.finder');

        foreach (UiServiceProvider::CONTEXTOS as $prefijo => $carpeta) {
            $registro = $finder->getClassNamespace($prefijo);
            $this->assertNotNull($registro, $prefijo);
            $this->assertSame('Ventas\\' . $carpeta . '\\UI\\Livewire', ltrim((string) $registro['classNamespace'], '\\'), $prefijo);
        }
    }

    public function test_los_componentes_se_resuelven_por_el_prefijo_de_su_contexto(): void
    {
        $this->repositorioMonedas();

        Livewire::test('monedas::editar-nombre-moneda')->assertSet('confirmando', false);
        Livewire::test('core::aviso-global')->assertSet('mensaje', '');
        $this->assertSame('monedas::editar-nombre-moneda', app('livewire.finder')->normalizeName(EditarNombreMoneda::class));
    }

    public function test_la_pagina_piloto_compone_el_componente_del_contexto(): void
    {
        $this->repositorioMonedas();

        Livewire::test(Nombres::class)
            ->assertSee('Nombres de monedas')
            ->assertSeeLivewire('monedas::editar-nombre-moneda');
    }

    public function test_la_ruta_piloto_se_carga_desde_el_contexto_con_route_livewire(): void
    {
        $ruta = Route::getRoutes()->getByName('monedas.nombres');

        $this->assertNotNull($ruta);
        $this->assertSame('configuracion/monedas/nombres', $ruta->uri());
        $this->assertSame(['GET', 'HEAD'], $ruta->methods());
        $this->assertSame('monedas::nombres', $ruta->getAction('livewire_component'));
        $this->assertContains('web', $ruta->gatherMiddleware());
        $this->assertContains('Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoSistema:configuracion.monedas', $ruta->gatherMiddleware());
    }

    public function test_no_hay_rutas_duplicadas(): void
    {
        $claves = [];

        foreach (Route::getRoutes()->getRoutes() as $ruta) {
            foreach ($ruta->methods() as $metodo) {
                $claves[] = $metodo . ' ' . ($ruta->getDomain() ?? '') . '/' . ltrim($ruta->uri(), '/');
            }
        }

        $duplicadas = array_keys(array_filter(array_count_values($claves), static fn (int $veces): bool => $veces > 1));

        $this->assertSame([], $duplicadas);
    }

    public function test_domain_y_application_no_importan_livewire(): void
    {
        $encontrados = [];
        $archivos = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('src'), RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($archivos as $archivo) {
            $ruta = str_replace('\\', '/', $archivo->getPathname());

            if (str_ends_with($ruta, '.php') && preg_match('#/src/[^/]+/(Domain|Application)/#', $ruta) === 1
                && str_contains((string) file_get_contents($ruta), 'Livewire')) {
                $encontrados[] = $ruta;
            }
        }

        $this->assertSame([], $encontrados);
    }

    private function repositorioMonedas(): void
    {
        $repositorio = new class implements MonedaRepository {
            public function listar(): array
            {
                $monedas = [
                    new Moneda(1, 'Peso', 'ARS', '$', 2, ',', '.', 'antes', '1', true, true),
                    new Moneda(2, 'Dólar', 'USD', 'US$', 2, ',', '.', 'antes', '1000', true, false),
                ];

                return $monedas;
            }

            public function listarActivas(): array
            {
                $monedas = $this->listar();

                return $monedas;
            }

            public function buscarPorId(int $id): ?Moneda
            {
                $encontrada = null;

                return $encontrada;
            }

            public function buscarPorCodigo(string $codigo): ?Moneda
            {
                $encontrada = null;

                return $encontrada;
            }

            public function obtenerPrincipal(): ?Moneda
            {
                $principal = $this->listar()[0];

                return $principal;
            }

            public function crear(array $datos): Moneda
            {
                throw new DomainException('No se usa en esta prueba.');
            }

            public function actualizar(int $id, array $datos): Moneda
            {
                throw new DomainException('No se usa en esta prueba.');
            }

            public function cambiarPrincipal(int $id, array $datos): array
            {
                throw new DomainException('No se usa en esta prueba.');
            }
        };
        app(Container::class)->instance(MonedaRepository::class, $repositorio);
    }
}
