<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Clientes\Domain\Entidades\Cliente;
use Ventas\Clientes\Domain\Repositorios\ClienteRepository;
use Ventas\Clientes\UI\Livewire\GestionClientes;
use Ventas\Contactos\Domain\Entidades\Contacto;
use Ventas\Contactos\Domain\Repositorios\ContactoRepository;
use Ventas\Contactos\UI\Livewire\GestionContactos;
use Ventas\Core\Infrastructure\Container\Container;

/**
 * UI-010: Clientes y Contactos en Livewire, livianos (listado paginado o búsqueda limitada) y sin recargar la página.
 */
final class ClientesContactosLivewireTest extends TestCase
{
    public function test_clientes_pagina_de_a_25_y_resume_el_total(): void
    {
        $this->clientes(30);

        Livewire::test(GestionClientes::class)
            ->assertSee('Página 1 de 2')
            ->assertSee('Cliente 01')
            ->assertDontSee('Cliente 30')
            ->call('nextPage')
            ->assertSee('Cliente 30')
            ->assertSee('Página 2 de 2');
    }

    public function test_clientes_filtra_por_estado_y_busca(): void
    {
        $repositorio = $this->clientes(4);

        Livewire::test(GestionClientes::class)
            ->set('estado', '0')
            ->assertSee('Cliente 04')
            ->assertDontSee('Cliente 01')
            ->set('estado', '')
            ->set('q', 'Cliente 02')
            ->assertSee('Cliente 02')
            ->assertDontSee('Cliente 03');

        $this->assertSame('Cliente 02', $repositorio->busqueda);
    }

    public function test_clientes_sin_permiso_no_abre_el_alta(): void
    {
        $this->clientes(1);

        Livewire::test(GestionClientes::class)
            ->call('nuevo')
            ->assertSet('panelAbierto', false)
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No tiene permiso para realizar esta acción.')
            ->assertDontSee('Nuevo cliente');
    }

    public function test_contactos_busca_crea_y_desactiva_con_confirmacion(): void
    {
        $repositorio = $this->contactos();

        Livewire::test(GestionContactos::class)
            ->assertSee('Escribí para buscar contactos.')
            ->set('q', 'ana')
            ->assertSee('Ana Gómez')
            ->call('nuevo')
            ->call('guardar')
            ->assertHasErrors(['formulario.nombre'])
            ->set('formulario.nombre', 'Luis')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertSet('panelAbierto', false)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Contacto creado.')
            ->call('pedirDesactivar', 7)
            ->assertSee('¿Desactivar este contacto?')
            ->call('desactivar')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Contacto desactivado.');

        $this->assertSame('Luis', $repositorio->creado['nombre'] ?? null);
        $this->assertSame([7], $repositorio->desactivados);
    }

    public function test_las_rutas_son_livewire_y_se_retiraron_las_viejas(): void
    {
        $clientes = Route::getRoutes()->getByName('clientes.index');
        $contactos = Route::getRoutes()->getByName('contactos.index');

        $this->assertSame('clientes::gestion-clientes', $clientes?->getAction('livewire_component'));
        $this->assertContains('Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoSistema:clientes.ver', $clientes->gatherMiddleware());
        $this->assertSame('contactos::gestion-contactos', $contactos?->getAction('livewire_component'));
        $this->assertContains('Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoRutaSistema', $contactos->gatherMiddleware());

        foreach (['clientes.buscar', 'clientes.mostrar', 'clientes.store', 'clientes.update', 'clientes.destroy', 'contactos.buscar', 'contactos.autocompletar', 'contactos.store', 'contactos.update', 'contactos.destroy'] as $retirada) {
            $this->assertNull(Route::getRoutes()->getByName($retirada), $retirada);
        }

        $this->assertFileDoesNotExist(base_path('src/Clientes/UI/Http/Controllers/ClientesController.php'));
        $this->assertFileDoesNotExist(base_path('src/Contactos/UI/Http/Controllers/ContactosController.php'));
    }

    private function clientes(int $cantidad): object
    {
        $repositorio = new class($cantidad) implements ClienteRepository {
            public string $busqueda = '';

            /** @var list<Cliente> */
            private array $clientes = [];

            public function __construct(int $cantidad)
            {
                for ($i = 1; $i <= $cantidad; $i++) {
                    $this->clientes[] = new Cliente(id: $i, nombre: sprintf('Cliente %02d', $i), numeroDocumento: (string) (30000000 + $i), activo: $i !== 4 || $cantidad > 4);
                }
            }

            public function listar(): array
            {
                return $this->clientes;
            }

            public function buscarPorId(int $id): ?Cliente
            {
                return $this->clientes[$id - 1] ?? null;
            }

            public function existeDocumento(string $documentoNormalizado, ?int $exceptoId = null): bool
            {
                return false;
            }

            public function buscar(string $texto, int $limite = 20): array
            {
                $this->busqueda = $texto;

                return array_values(array_filter($this->clientes, static fn (Cliente $c): bool => str_contains($c->nombre(), $texto)));
            }

            public function guardar(Cliente $cliente): Cliente
            {
                return $cliente;
            }

            public function actualizar(Cliente $cliente): void
            {
            }

            public function eliminar(int $id): void
            {
            }

            public function tieneHistorialAsociado(int $id): bool
            {
                return true;
            }

            public function inicializarEsquemaFiscal(): void
            {
            }
        };
        app(Container::class)->instance(ClienteRepository::class, $repositorio);

        return $repositorio;
    }

    private function contactos(): object
    {
        $repositorio = new class implements ContactoRepository {
            /** @var array<string, mixed> */
            public array $creado = [];

            /** @var list<int> */
            public array $desactivados = [];

            public function buscarPorId(int $id): ?Contacto
            {
                return null;
            }

            public function buscarPorDocumento(string $documento): ?Contacto
            {
                return null;
            }

            public function buscarPorTelefono(string $telefono): ?Contacto
            {
                return null;
            }

            public function buscarPorNombre(string $nombre): array
            {
                return [];
            }

            public function autocompletar(string $texto, string $sort = 'nombre', string $direction = 'asc'): array
            {
                return [Contacto::desdeArray(['id' => 7, 'nombre' => 'Ana', 'apellido' => 'Gómez', 'activo' => true])];
            }

            public function crear(array $datos): Contacto
            {
                $this->creado = $datos;

                return Contacto::desdeArray(['id' => 8, 'nombre' => (string) $datos['nombre'], 'activo' => true]);
            }

            public function actualizar(int $id, array $datos): ?Contacto
            {
                return null;
            }

            public function desactivar(int $id): bool
            {
                $this->desactivados[] = $id;

                return true;
            }
        };
        app()->instance(ContactoRepository::class, $repositorio);

        return $repositorio;
    }
}
