<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use DomainException;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;
use Ventas\Core\Infrastructure\Container\Container;
use Ventas\Core\UI\Livewire\AvisoGlobal;
use Ventas\Core\UI\Navegacion\MenuNavegacion;
use Ventas\Monedas\Domain\Entidades\Moneda;
use Ventas\Monedas\Domain\Repositorios\MonedaRepository;
use Ventas\Monedas\UI\Livewire\EditarNombreMoneda;

/**
 * UI-001: tema Tailwind, layouts, componentes comunes y aviso global con Livewire, sin AdminLTE ni JavaScript propio.
 */
final class BaseVisualTailwindTest extends TestCase
{
    private const ARCHIVOS_NUEVOS = [
        'src/Core/UI/Views/layouts/base.blade.php',
        'src/Core/UI/Views/layouts/invitado.blade.php',
        'src/Core/UI/Views/muestra.blade.php',
        'src/Core/UI/Views/livewire/aviso-global.blade.php',
        'src/Monedas/UI/Views/livewire/editar-nombre-moneda.blade.php',
    ];

    public function test_el_tema_define_la_paleta_azul_y_la_letra_del_sistema(): void
    {
        $css = (string) file_get_contents(base_path('resources/css/app.css'));

        $this->assertStringContainsString('@theme', $css);
        $this->assertStringContainsString('--color-marca-600: #0d6efd', $css);
        $this->assertStringContainsString("'Segoe UI'", $css);
        $this->assertStringContainsString("@source '../../src'", $css);
        $this->assertStringNotContainsString('Instrument Sans', $css);
    }

    public function test_los_layouts_nuevos_no_cargan_adminlte_ni_javascript_propio(): void
    {
        foreach (self::ARCHIVOS_NUEVOS as $archivo) {
            $sinComentarios = (string) preg_replace('/\{\{--.*?--\}\}/s', '', (string) file_get_contents(base_path($archivo)));
            $contenido = strtolower($sinComentarios);
            $this->assertStringNotContainsString('adminlte', $contenido, $archivo);
            $this->assertStringNotContainsString('bootstrap', $contenido, $archivo);
            $this->assertStringNotContainsString('<script', $contenido, $archivo);
            if ($archivo !== 'src/Core/UI/Views/layouts/base.blade.php') {
                // El layout base usa atributos de Alpine solo para el foco (UI-025, DEC-2026-11-30-01).
                $this->assertStringNotContainsString('x-data', $contenido, $archivo);
            }
        }

        foreach (['base', 'invitado'] as $layout) {
            $contenido = (string) file_get_contents(base_path("src/Core/UI/Views/layouts/{$layout}.blade.php"));
            $this->assertStringContainsString("@vite('resources/css/app.css')", $contenido);
            $this->assertStringContainsString('@livewireStyles', $contenido);
            $this->assertStringContainsString('@livewireScripts', $contenido);
            $this->assertStringContainsString('<livewire:core::aviso-global />', $contenido);
        }
    }

    public function test_no_hay_archivos_js_propios_en_la_ui_compartida(): void
    {
        $js = array_merge(
            glob(base_path('src/Core/UI/**/*.js')) ?: [],
            glob(base_path('src/Core/UI/*.js')) ?: [],
            glob(base_path('src/Monedas/UI/**/*.js')) ?: []
        );

        $this->assertSame([], $js);
    }

    public function test_el_boton_muestra_carga_y_se_bloquea_mientras_corre_la_accion(): void
    {
        $html = Blade::render('<x-ui.boton accion="guardar">Guardar</x-ui.boton>');

        $this->assertStringContainsString('wire:loading.attr="disabled"', $html);
        $this->assertStringContainsString('wire:target="guardar"', $html);
        $this->assertStringContainsString('focus-visible:outline-2', $html);
        $this->assertStringContainsString('Guardar', $html);
    }

    public function test_el_campo_tiene_etiqueta_y_marca_el_error(): void
    {
        $html = Blade::render('<x-ui.campo etiqueta="Correo" nombre="correo" error="No es válido." />');

        $this->assertStringContainsString('<label for="campo-correo"', $html);
        $this->assertStringContainsString('aria-invalid="true"', $html);
        $this->assertStringContainsString('aria-describedby="campo-correo-error"', $html);
        $this->assertStringContainsString('No es válido.', $html);
    }

    /** Pedido del 2026-11-30: obligatorio en rojo debajo del campo, sin globos del navegador ni avisos flotantes. */
    public function test_el_campo_obligatorio_se_marca_sin_globo_del_navegador(): void
    {
        $html = Blade::render('<x-ui.campo etiqueta="Nombre" nombre="nombre" obligatorio error="Completá este campo." />');

        $this->assertStringContainsString('aria-required="true"', $html);
        $this->assertStringContainsString('text-peligro-600', $html);
        $this->assertStringContainsString('Completá este campo.', $html);
        $this->assertStringContainsString('ring-peligro-600', $html);
        $this->assertDoesNotMatchRegularExpression('/\srequired[\s>=]/', $html);
        $this->assertSame('Completá este campo.', __('validation.required', ['attribute' => 'nombre']));
    }

    /** UI-025: el layout base pone el foco y la impresión directa usa un marco invisible. */
    public function test_foco_e_impresion_directa(): void
    {
        $base = (string) file_get_contents(base_path('src/Core/UI/Views/layouts/base.blade.php'));
        $this->assertStringContainsString('x-on:enfocar.window', $base);
        $this->assertStringContainsString("Livewire.hook('morph.added'", $base);
        $this->assertStringContainsString('noValidate = true', $base);

        $marco = Blade::render('<x-ui.imprimir url="/ventas/1/imprimir?auto_print=1" />');
        $this->assertStringContainsString('<iframe', $marco);
        $this->assertStringContainsString('src="/ventas/1/imprimir?auto_print=1"', $marco);
        $this->assertSame('', trim(Blade::render('<x-ui.imprimir />')));

        $modal = Blade::render('<x-ui.modal :abierto="true" titulo="Confirmar" cerrar="cerrar">Texto</x-ui.modal>');
        $this->assertStringContainsString('wire:keydown.escape="cerrar"', $modal);
    }

    /** UI-036: solo lo que se abre desde el menú lateral va en la página; el resto de las cargas va en ventana flotante. */
    public function test_formularios_flotantes_salvo_los_del_menu_lateral(): void
    {
        $flotante = Blade::render('<x-ui.formulario :abierto="true" titulo="Editar cliente" cerrar="cerrar">Campos</x-ui.formulario>');
        $enPagina = Blade::render('<x-ui.formulario :abierto="true" :en-pagina="true" titulo="Nuevo cliente" cerrar="cerrar">Campos</x-ui.formulario>');
        $cerrado = Blade::render('<x-ui.formulario :abierto="false" titulo="Nuevo cliente" cerrar="cerrar">Campos</x-ui.formulario>');

        $this->assertStringContainsString('role="dialog"', $flotante);
        $this->assertStringContainsString('data-formulario', $flotante);
        $this->assertStringContainsString('wire:keydown.escape="cerrar"', $flotante);
        $this->assertStringContainsString('data-formulario', $enPagina);
        $this->assertStringContainsString('wire:keydown.escape="cerrar"', $enPagina);
        $this->assertStringNotContainsString('role="dialog"', $enPagina);
        $this->assertStringNotContainsString('fixed', $enPagina);
        $this->assertStringNotContainsString('data-formulario', $cerrado);

        // UI-037: en la página el título va a la barra de arriba y no se repite adentro.
        // Un solo título: las pantallas con tituloPropio no muestran el general (nada de «Nueva reparaciónReparaciones»).
        $this->assertStringNotContainsString('<h2', $enPagina);
        $base = (string) file_get_contents(base_path('src/Core/UI/Views/layouts/base.blade.php'));
        $this->assertStringContainsString('id="titulo-pantalla"', $base);
        $this->assertStringContainsString("@unless (\$tituloPropio ?? false)", $base);
        $reparaciones = (string) file_get_contents(base_path('src/Reparaciones/UI/Views/livewire/reparaciones.blade.php'));
        $this->assertStringNotContainsString('← Reparaciones', $reparaciones);
        foreach (['Clientes/UI/Livewire/GestionClientes', 'Monedas/UI/Livewire/GestionMonedas', 'Reparaciones/UI/Livewire/Reparaciones', 'Usuarios/UI/Livewire/GestionUsuarios', 'Productos/UI/Livewire/Productos', 'Stock/UI/Livewire/Stock'] as $componente) {
            $this->assertStringContainsString("'tituloPropio' => true", (string) file_get_contents(base_path('src/' . $componente . '.php')), $componente);
        }
        foreach (['Clientes/UI/Views/livewire/gestion-clientes', 'Monedas/UI/Views/livewire/gestion-monedas', 'Reparaciones/UI/Views/livewire/reparaciones', 'Usuarios/UI/Views/livewire/gestion-usuarios', 'Productos/UI/Views/livewire/productos', 'Stock/UI/Views/livewire/stock'] as $vista) {
            $this->assertSame(1, substr_count((string) file_get_contents(base_path('src/' . $vista . '.blade.php')), '<x-ui.titulo-pantalla>'), $vista);
        }

        foreach (['Clientes/UI/Views/livewire/gestion-clientes', 'Productos/UI/Views/livewire/productos', 'Stock/UI/Views/livewire/stock', 'Usuarios/UI/Views/livewire/gestion-usuarios'] as $vista) {
            $contenido = (string) file_get_contents(base_path('src/' . $vista . '.blade.php'));
            $this->assertStringContainsString(':en-pagina="$editandoId === null"', $contenido, $vista);
        }

        $nuevaVenta = (string) file_get_contents(base_path('src/Ventas/UI/Views/livewire/nueva-venta.blade.php'));
        $this->assertMatchesRegularExpression('/role="dialog"[^>]*aria-labelledby="titulo-buscador"/', $nuevaVenta);
    }

    public function test_tarjeta_tabla_modal_y_aviso_renderizan(): void
    {
        $tarjeta = Blade::render('<x-ui.tarjeta titulo="Resumen">Contenido</x-ui.tarjeta>');
        $tabla = Blade::render('<x-ui.tabla titulo="Lista"><x-slot:encabezado><th>A</th></x-slot:encabezado><tr><td>1</td></tr></x-ui.tabla>');
        $modalAbierto = Blade::render('<x-ui.modal :abierto="true" titulo="Confirmar">Texto</x-ui.modal>');
        $modalCerrado = Blade::render('<x-ui.modal :abierto="false" titulo="Confirmar">Texto</x-ui.modal>');
        $aviso = Blade::render('<x-ui.aviso tipo="error">Falló</x-ui.aviso>');

        $this->assertStringContainsString('Resumen', $tarjeta);
        $this->assertStringContainsString('<caption class="sr-only">Lista</caption>', $tabla);
        $this->assertStringContainsString('role="dialog"', $modalAbierto);
        $this->assertStringContainsString('aria-modal="true"', $modalAbierto);
        $this->assertStringNotContainsString('role="dialog"', $modalCerrado);
        $this->assertStringContainsString('role="alert"', $aviso);
    }

    public function test_el_aviso_global_muestra_y_cierra_avisos(): void
    {
        Livewire::test(AvisoGlobal::class)
            ->assertSet('mensaje', '')
            ->dispatch('aviso', tipo: 'error', mensaje: 'No se pudo guardar.')
            ->assertSet('tipo', 'error')
            ->assertSee('No se pudo guardar.')
            ->assertSeeHtml('role="alert"')
            ->call('cerrar')
            ->assertSet('mensaje', '')
            ->dispatch('aviso', tipo: 'desconocido', mensaje: 'Hola')
            ->assertSet('tipo', 'info');
    }

    public function test_el_aviso_global_toma_el_mensaje_flash_de_la_sesion(): void
    {
        session()->flash('success', 'Venta guardada.');

        Livewire::test(AvisoGlobal::class)
            ->assertSet('tipo', 'exito')
            ->assertSee('Venta guardada.');
    }

    public function test_la_mutacion_real_avisa_exito_solo_despues_de_guardar(): void
    {
        $repositorio = $this->repositorioMonedas();

        Livewire::test(EditarNombreMoneda::class)
            ->set('monedaId', '2')
            ->assertSet('nombre', 'Dólar')
            ->set('nombre', 'Dólar estadounidense')
            ->call('pedirConfirmacion')
            ->assertSet('confirmando', true)
            ->assertSeeHtml('role="dialog"')
            ->call('confirmar')
            ->assertSet('confirmando', false)
            ->assertDispatched('aviso', tipo: 'exito', mensaje: 'Nombre de la moneda actualizado correctamente.');

        $this->assertSame('Dólar estadounidense', $repositorio->guardado[2]['nombre'] ?? null);
        $this->assertSame('USD', $repositorio->guardado[2]['codigo'] ?? null);
    }

    public function test_la_regla_de_negocio_muestra_aviso_de_error_y_no_guarda(): void
    {
        $repositorio = $this->repositorioMonedas();

        Livewire::test(EditarNombreMoneda::class)
            ->set('monedaId', '1')
            ->set('nombre', 'Otro nombre')
            ->call('pedirConfirmacion')
            ->call('confirmar')
            ->assertDispatched('aviso', tipo: 'error')
            ->assertNotDispatched('aviso', tipo: 'exito');

        $this->assertSame([], $repositorio->guardado);
    }

    public function test_un_error_inesperado_muestra_mensaje_generico(): void
    {
        $repositorio = $this->repositorioMonedas();
        $repositorio->fallar = true;

        Livewire::test(EditarNombreMoneda::class)
            ->set('monedaId', '2')
            ->call('pedirConfirmacion')
            ->call('confirmar')
            ->assertDispatched('aviso', tipo: 'error', mensaje: 'No se pudo completar la operación. No se guardó ningún cambio.');
    }

    public function test_la_validacion_pide_moneda_y_nombre(): void
    {
        $this->repositorioMonedas();

        Livewire::test(EditarNombreMoneda::class)
            ->call('pedirConfirmacion')
            ->assertHasErrors(['monedaId', 'nombre'])
            ->assertSet('confirmando', false);
    }

    public function test_el_menu_solo_muestra_lo_permitido(): void
    {
        $menu = (new MenuNavegacion())->construir(
            false,
            false,
            static fn (array $accion): bool => ($accion['permiso'] ?? null) === 'ventas.crear',
            static fn (string $patron): bool => $patron === 'ventas/nueva*'
        );

        $this->assertSame('Ventas', $menu['nombre']);
        $this->assertCount(1, $menu['secciones']);
        $this->assertSame('ventas', $menu['secciones'][0]['id']);
        $this->assertTrue($menu['secciones'][0]['activa']);
        $this->assertSame('Nueva venta', $menu['secciones'][0]['grupos'][0]['acciones'][0]['label']);
    }

    public function test_el_menu_de_administrador_aparece_solo_para_el_usuario_de_sistema(): void
    {
        $todo = static fn (array $accion): bool => true;
        $nada = static fn (string $patron): bool => false;
        $menu = new MenuNavegacion();

        $ids = array_column($menu->construir(true, true, $todo, $nada)['secciones'], 'id');
        $idsSinAdmin = array_column($menu->construir(true, false, $todo, $nada)['secciones'], 'id');

        $this->assertSame(['reparaciones', 'configuracion-reparaciones', 'administrador'], $ids);
        $this->assertNotContains('administrador', $idsSinAdmin);
    }

    private function repositorioMonedas(): object
    {
        $repositorio = new class implements MonedaRepository {
            /** @var array<int, array<string, bool|int|string>> */
            public array $guardado = [];

            public bool $fallar = false;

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

                foreach ($this->listar() as $moneda) {
                    $encontrada = $moneda->id() === $id ? $moneda : $encontrada;
                }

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
                if ($this->fallar) {
                    throw new \RuntimeException('Base de datos caída.');
                }

                $this->guardado[$id] = $datos;
                $moneda = new Moneda($id, (string) $datos['nombre'], (string) $datos['codigo'], (string) $datos['simbolo'], (int) $datos['decimales'], (string) $datos['separador_decimal'], (string) $datos['separador_miles'], (string) $datos['posicion_simbolo'], (string) $datos['valor_conversion'], (bool) $datos['activa'], (bool) $datos['es_base']);

                return $moneda;
            }

            public function cambiarPrincipal(int $id, array $datos): array
            {
                throw new DomainException('No se usa en esta prueba.');
            }
        };
        app(Container::class)->instance(MonedaRepository::class, $repositorio);

        return $repositorio;
    }
}
