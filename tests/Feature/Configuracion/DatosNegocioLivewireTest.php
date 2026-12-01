<?php

declare(strict_types=1);

namespace Tests\Feature\Configuracion;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Configuracion\Domain\Repositorios\ConfiguracionRepository;
use Ventas\Configuracion\UI\Livewire\DatosNegocio;
use Ventas\Core\Infrastructure\Container\Container;

/**
 * UI-012: Configuración › Datos del negocio en Livewire. La configuración se lee y se guarda en un repositorio falso,
 * así la prueba no toca los datos reales ni la imagen del comercio.
 */
final class DatosNegocioLivewireTest extends TestCase
{
    public function test_la_ruta_es_livewire_y_la_imagen_sigue_en_el_controlador(): void
    {
        $ruta = Route::getRoutes()->getByName('configuracion.ventas');

        $this->assertNotNull($ruta);
        $this->assertSame('configuracion/ventas', $ruta->uri());
        $this->assertSame('configuracion::datos-negocio', $ruta->getAction('livewire_component'));
        $this->assertContains('Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoSistema:configuracion.negocio', $ruta->gatherMiddleware());
        $this->assertNull(Route::getRoutes()->getByName('configuracion.ventas.guardar'));
        $this->assertNotNull(Route::getRoutes()->getByName('configuracion.ventas.imagen'));
        $this->assertFalse(method_exists('Ventas\\Configuracion\\UI\\Http\\Controllers\\ConfiguracionController', 'ventas'));
        $this->assertFalse(method_exists('Ventas\\Configuracion\\UI\\Http\\Controllers\\ConfiguracionController', 'guardarVentas'));
        $this->assertFileDoesNotExist(base_path('src/Configuracion/UI/Views/ventas.blade.php'));
    }

    public function test_carga_los_datos_y_guarda_las_mismas_claves(): void
    {
        $repositorio = $this->repositorio();

        Livewire::test(DatosNegocio::class)
            ->assertSet('campos.nombre_comercio', 'Mi Comercio')
            ->assertSet('campos.direccion', 'Calle 1')
            ->assertSet('imprimir.cuit', false)
            ->assertSet('formato', '58')
            ->assertSet('horarios', [['dias' => 'Lunes a Viernes', 'desde' => '08:00', 'hasta' => '12:00']])
            ->assertDontSee('XX-XXXXXXXX-X')
            ->set('imprimir.cuit', true)
            ->assertSee('XX-XXXXXXXX-X')
            ->set('campos.cuit', '20-12345678-9')
            ->call('agregarHorario')
            ->set('horarios.1.dias', 'Sábado')
            ->set('pie', '  Gracias  ')
            ->call('guardar')
            ->assertHasNoErrors()
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Configuración de Ventas guardada correctamente.');

        $datos = $repositorio->guardado;
        $this->assertSame('Mi Comercio', $datos['ventas_comprobante_nombre_comercio']);
        $this->assertSame('20-12345678-9', $datos['ventas_comprobante_cuit']);
        $this->assertSame('1', $datos['ventas_comprobante_imprimir_cuit']);
        $this->assertSame('58', $datos['ventas_comprobante_formato']);
        $this->assertSame('Gracias', $datos['ventas_comprobante_pie']);
        $this->assertSame('publico/assets/img/logo.png', $datos['ventas_comprobante_imagen']);
        $this->assertSame('AR', $datos['pais_comercio']);
        $this->assertCount(2, json_decode($datos['ventas_comprobante_horarios'], true));
    }

    public function test_rechaza_formato_pais_horario_e_imagen_invalidos_sin_guardar(): void
    {
        $repositorio = $this->repositorio();

        Livewire::test(DatosNegocio::class)
            ->set('imagen', UploadedFile::fake()->create('documento.pdf', 10, 'application/pdf'))
            ->assertHasErrors(['imagen'])
            ->set('imagen', null)
            ->set('formato', 'xx')
            ->set('pais', 'ZZ')
            ->set('horarios.0.desde', '')
            ->call('guardar')
            ->assertHasErrors(['formato', 'pais', 'horarios.0'])
            ->assertNotDispatched('aviso', tipo: 'error')
            ->assertNotDispatched('aviso', tipo: 'exito');

        $this->assertNull($repositorio->guardado);
    }

    public function test_quitar_la_imagen_guarda_la_ruta_vacia(): void
    {
        $repositorio = $this->repositorio();

        Livewire::test(DatosNegocio::class)
            ->call('quitarImagen')
            ->assertSet('eliminarImagen', true)
            ->call('quitarHorario', 0)
            ->assertSet('horarios', [])
            ->call('guardar')
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Configuración de Ventas guardada correctamente.')
            ->assertSet('tieneImagen', false);

        $this->assertSame('', $repositorio->guardado['ventas_comprobante_imagen']);
        $this->assertSame('[]', $repositorio->guardado['ventas_comprobante_horarios']);
    }

    private function repositorio(): object
    {
        $repositorio = new class implements ConfiguracionRepository {
            /** @var array<string, mixed>|null */
            public ?array $guardado = null;

            public function obtenerGeneral(): array { return []; }

            public function obtenerFiscal(): array
            {
                return ['empresa' => [
                    'nombre_comercio' => 'Mi Comercio', 'direccion_comercio' => 'Calle 1', 'imprimir_cuit' => '0',
                    'formato_impresion_ticket' => '58', 'pais_comercio' => 'AR', 'logo_ticket' => 'publico/assets/img/logo.png',
                    'horario_comercial' => '[{"dias":"Lunes a Viernes","desde":"08:00","hasta":"12:00"}]',
                ]];
            }

            public function obtenerVenta(): array { return []; }

            public function obtenerBalanza(): array { return []; }

            public function obtenerAuth(): array { return []; }

            public function stockGeneralHabilitado(): bool { return true; }

            public function guardar(array $datos): bool
            {
                $this->guardado = $datos;

                return true;
            }

            public function restablecerGrupo(string $grupo): bool { return true; }

            public function obtenerGrupo(string $grupo): array { return []; }

            public function obtenerMetadatos(): array { return []; }

            public function inicializarEsquema(): bool { return true; }
        };
        app(Container::class)->instance(ConfiguracionRepository::class, $repositorio);

        return $repositorio;
    }
}
