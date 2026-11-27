<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Comprueba la migración de la UI a src/<Contexto>/UI (DEC-2026-11-26-03).
 * Se agrega un caso por cada contexto migrado.
 */
final class UbicacionUiTest extends TestCase
{
    /** @return array<string, array{string, string, string, string, string}> */
    public static function contextosMigrados(): array
    {
        $casos = [
            'sistema' => [
                'sistema::diagnostico',
                'src/Sistema/UI/Views/diagnostico.blade.php',
                'sistema.diagnostico',
                'Ventas\\Sistema\\UI\\Http\\Controllers\\SistemaController',
                'resources/views/sistema/diagnostico.blade.php',
            ],
            'instalacion' => [
                'instalacion::index',
                'src/Instalacion/UI/Views/index.blade.php',
                'instalacion.index',
                'Ventas\\Instalacion\\UI\\Http\\Controllers\\InstalacionController',
                'resources/views/instalacion/index.blade.php',
            ],
            'backups' => [
                'backups::index',
                'src/Backups/UI/Views/index.blade.php',
                'backups.index',
                'Ventas\\Backups\\UI\\Http\\Controllers\\BackupsController',
                'resources/views/backups/index.blade.php',
            ],
            'estadisticas' => [
                'estadisticas::index',
                'src/Estadisticas/UI/Views/index.blade.php',
                'estadisticas.index',
                'Ventas\\Estadisticas\\UI\\Http\\Controllers\\EstadisticasController',
                'resources/views/estadisticas/index.blade.php',
            ],
            'estadisticas-panel' => [
                'estadisticas::panel',
                'src/Estadisticas/UI/Views/panel.blade.php',
                'estadisticas.index',
                'Ventas\\Estadisticas\\UI\\Http\\Controllers\\EstadisticasController',
                'resources/views/estadisticas/panel.blade.php',
            ],
            'exportaciones' => [
                'exportaciones::index',
                'src/Exportaciones/UI/Views/index.blade.php',
                'exportaciones.index',
                'Ventas\\Exportaciones\\UI\\Http\\Controllers\\ExportacionesController',
                'resources/views/exportaciones/index.blade.php',
            ],
            'exportaciones-reporte' => [
                'exportaciones::reporte',
                'src/Exportaciones/UI/Views/reporte.blade.php',
                'exportaciones.reportes.mostrar',
                'Ventas\\Exportaciones\\UI\\Http\\Controllers\\ExportacionesController',
                'resources/views/exportaciones/reporte.blade.php',
            ],
            'inicio' => [
                'inicio::index',
                'src/Inicio/UI/Views/index.blade.php',
                'inicio.index',
                'Ventas\\Inicio\\UI\\Http\\Controllers\\InicioController',
                'resources/views/inicio/index.blade.php',
            ],
            'inicio-dashboard' => [
                'inicio::dashboard',
                'src/Inicio/UI/Views/dashboard.blade.php',
                'inicio.index',
                'Ventas\\Inicio\\UI\\Http\\Controllers\\InicioController',
                'resources/views/inicio/dashboard.blade.php',
            ],
            'inicio-actividad' => [
                'inicio::componentes.actividad',
                'src/Inicio/UI/Views/componentes/actividad.blade.php',
                'inicio.index',
                'Ventas\\Inicio\\UI\\Http\\Controllers\\InicioController',
                'resources/views/inicio/componentes/actividad.blade.php',
            ],
            'inicio-icono-3' => [
                'inicio::componentes.icono-3',
                'src/Inicio/UI/Views/componentes/icono-3.blade.php',
                'inicio.index',
                'Ventas\\Inicio\\UI\\Http\\Controllers\\InicioController',
                'resources/views/inicio/componentes/icono-3.blade.php',
            ],
            'contactos' => [
                'contactos::index',
                'src/Contactos/UI/Views/index.blade.php',
                'contactos.index',
                'Ventas\\Contactos\\UI\\Http\\Controllers\\ContactosController',
                'resources/views/contactos/index.blade.php',
            ],
            'usuarios' => [
                'usuarios::index',
                'src/Usuarios/UI/Views/index.blade.php',
                'usuarios.index',
                'Ventas\\Usuarios\\UI\\Http\\Controllers\\UsuariosController',
                'resources/views/usuarios/index.blade.php',
            ],
            'auth-login' => [
                'auth::login',
                'src/Auth/UI/Views/login.blade.php',
                'login',
                'Ventas\\Auth\\UI\\Http\\Controllers\\LoginController',
                'resources/views/auth/login.blade.php',
            ],
            'auth-acceso-administrativo' => [
                'auth::acceso-administrativo',
                'src/Auth/UI/Views/acceso-administrativo.blade.php',
                'acceso.administrativo.create',
                'Ventas\\Auth\\UI\\Http\\Controllers\\AccesoAdministrativoController',
                'resources/views/auth/acceso-administrativo.blade.php',
            ],
            'configuracion' => [
                'configuracion::index',
                'src/Configuracion/UI/Views/index.blade.php',
                'configuracion.index',
                'Ventas\\Configuracion\\UI\\Http\\Controllers\\ConfiguracionController',
                'resources/views/configuracion/index.blade.php',
            ],
            'configuracion-ventas' => [
                'configuracion::ventas',
                'src/Configuracion/UI/Views/ventas.blade.php',
                'configuracion.ventas',
                'Ventas\\Configuracion\\UI\\Http\\Controllers\\ConfiguracionController',
                'resources/views/configuracion/ventas.blade.php',
            ],
            'configuracion-acceso' => [
                'configuracion::acceso',
                'src/Configuracion/UI/Views/acceso.blade.php',
                'configuracion.acceso.index',
                'Ventas\\Configuracion\\UI\\Http\\Controllers\\AccesoController',
                'resources/views/configuracion/acceso.blade.php',
            ],
            'configuracion-funcionalidades' => [
                'configuracion::funcionalidades',
                'src/Configuracion/UI/Views/funcionalidades.blade.php',
                'configuracion.funcionalidades.index',
                'Ventas\\Configuracion\\UI\\Http\\Controllers\\FuncionalidadesController',
                'resources/views/configuracion/funcionalidades.blade.php',
            ],
            'monedas' => [
                'monedas::index',
                'src/Monedas/UI/Views/index.blade.php',
                'configuracion.monedas.index',
                'Ventas\\Monedas\\UI\\Http\\Controllers\\MonedasController',
                'resources/views/configuracion/monedas.blade.php',
            ],
            'clientes' => [
                'clientes::index',
                'src/Clientes/UI/Views/index.blade.php',
                'clientes.index',
                'Ventas\\Clientes\\UI\\Http\\Controllers\\ClientesController',
                'resources/views/clientes/index.blade.php',
            ],
            'presupuestos' => [
                'presupuestos::index',
                'src/Presupuestos/UI/Views/index.blade.php',
                'presupuestos.index',
                'Ventas\\Presupuestos\\UI\\Http\\Controllers\\PresupuestosController',
                'resources/views/presupuestos/index.blade.php',
            ],
            'presupuestos-show' => [
                'presupuestos::show',
                'src/Presupuestos/UI/Views/show.blade.php',
                'presupuestos.show',
                'Ventas\\Presupuestos\\UI\\Http\\Controllers\\PresupuestosController',
                'resources/views/presupuestos/show.blade.php',
            ],
            'cuentas-corrientes' => [
                'cuentas-corrientes::index',
                'src/CuentasCorrientes/UI/Views/index.blade.php',
                'cuentas-corrientes.index',
                'Ventas\\CuentasCorrientes\\UI\\Http\\Controllers\\CuentasCorrientesController',
                'resources/views/cuentas-corrientes/index.blade.php',
            ],
            'cuentas-corrientes-recibos' => [
                'cuentas-corrientes::recibos',
                'src/CuentasCorrientes/UI/Views/recibos.blade.php',
                'cuentas-corrientes.recibos',
                'Ventas\\CuentasCorrientes\\UI\\Http\\Controllers\\CuentasCorrientesController',
                'resources/views/cuentas-corrientes/recibos.blade.php',
            ],
            'cuentas-corrientes-recibo' => [
                'cuentas-corrientes::recibo',
                'src/CuentasCorrientes/UI/Views/recibo.blade.php',
                'cuentas-corrientes.recibo',
                'Ventas\\CuentasCorrientes\\UI\\Http\\Controllers\\CuentasCorrientesController',
                'resources/views/cuentas-corrientes/recibo.blade.php',
            ],
            'stock' => [
                'stock::index',
                'src/Stock/UI/Views/index.blade.php',
                'stock.index',
                'Ventas\\Stock\\UI\\Http\\Controllers\\StockController',
                'resources/views/stock/index.blade.php',
            ],
            'productos' => [
                'productos::index',
                'src/Productos/UI/Views/index.blade.php',
                'productos.index',
                'Ventas\\Productos\\UI\\Http\\Controllers\\ProductosController',
                'resources/views/productos/index.blade.php',
            ],
            'reparaciones' => [
                'reparaciones::index',
                'src/Reparaciones/UI/Views/index.blade.php',
                'reparaciones.index',
                'Ventas\\Reparaciones\\UI\\Http\\Controllers\\ReparacionesController',
                'resources/views/reparaciones/index.blade.php',
            ],
            'reparaciones-configuracion' => [
                'reparaciones::configuracion',
                'src/Reparaciones/UI/Views/configuracion.blade.php',
                'reparaciones.configuracion',
                'Ventas\\Reparaciones\\UI\\Http\\Controllers\\ReparacionesController',
                'resources/views/reparaciones/configuracion.blade.php',
            ],
            'reparaciones-equipos' => [
                'reparaciones::equipos',
                'src/Reparaciones/UI/Views/equipos.blade.php',
                'reparaciones.equipos',
                'Ventas\\Reparaciones\\UI\\Http\\Controllers\\ReparacionesController',
                'resources/views/reparaciones/equipos.blade.php',
            ],
            'ventas-nueva' => [
                'ventas::nueva',
                'src/Ventas/UI/Views/nueva.blade.php',
                'ventas.nueva',
                'Ventas\\Ventas\\UI\\Http\\Controllers\\NuevaVentaController',
                'resources/views/ventas/nueva.blade.php',
            ],
            'ventas-consultar' => [
                'ventas::consultar',
                'src/Ventas/UI/Views/consultar.blade.php',
                'ventas.consultar',
                'Ventas\\Ventas\\UI\\Http\\Controllers\\NuevaVentaController',
                'resources/views/ventas/consultar.blade.php',
            ],
            'ventas-show' => [
                'ventas::show',
                'src/Ventas/UI/Views/show.blade.php',
                'ventas.show',
                'Ventas\\Ventas\\UI\\Http\\Controllers\\NuevaVentaController',
                'resources/views/ventas/show.blade.php',
            ],
        ];

        return $casos;
    }

    #[DataProvider('contextosMigrados')]
    public function test_la_vista_y_el_controlador_viven_en_src(
        string $vista,
        string $archivoNuevo,
        string $ruta,
        string $controlador,
        string $archivoViejo
    ): void {
        $accion = (string) Route::getRoutes()->getByName($ruta)?->getActionName();

        self::assertTrue(view()->exists($vista), "No se resuelve la vista {$vista}");
        self::assertFileExists(base_path($archivoNuevo));
        $claseAccion = explode('@', $accion)[0];

        self::assertSame($controlador, $claseAccion, "La ruta {$ruta} no usa {$controlador}");
        self::assertTrue(class_exists($controlador));
        self::assertFileDoesNotExist(base_path($archivoViejo), "Quedó el archivo viejo {$archivoViejo}");
    }

    public function test_la_ui_compartida_vive_en_core(): void
    {
        $componentes = [
            'alerta-global',
            'badge-tipo-stock',
            'comprobante-flotante',
            'encabezado-comercio-ventas',
            'impresion-directa',
            'listado-ajax',
            'tabla-encabezado-ordenable',
        ];
        $rutasAnonimas = array_column(Blade::getAnonymousComponentPaths(), 'path');

        self::assertTrue(view()->exists('core::layouts.app'));
        self::assertFileDoesNotExist(base_path('resources/views/layouts/app.blade.php'));
        self::assertContains(base_path('src/Core/UI/Views/components'), $rutasAnonimas);

        foreach ($componentes as $componente) {
            self::assertTrue(view()->exists('core::components.' . $componente), "No se resuelve el componente {$componente}");
            self::assertFileDoesNotExist(base_path('resources/views/components/' . $componente . '.blade.php'));
        }
    }

    public function test_middleware_y_requests_viven_en_su_contexto(): void
    {
        $clases = [
            'Ventas\\Auth\\UI\\Http\\Middleware\\VerificarAutenticacionSistema' => 'app/Http/Middleware/VerificarAutenticacionSistema.php',
            'Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoSistema' => 'app/Http/Middleware/VerificarPermisoSistema.php',
            'Ventas\\Permisos\\UI\\Http\\Middleware\\VerificarPermisoRutaSistema' => 'app/Http/Middleware/VerificarPermisoRutaSistema.php',
            'Ventas\\Auth\\UI\\Http\\Requests\\LoginRequest' => 'app/Http/Requests/Auth/LoginRequest.php',
        ];

        foreach ($clases as $clase => $archivoViejo) {
            self::assertTrue(class_exists($clase), "No existe {$clase}");
            self::assertFileDoesNotExist(base_path($archivoViejo), "Quedó el archivo viejo {$archivoViejo}");
        }
    }

    public function test_core_no_contiene_contextos_de_negocio_ni_piezas_sin_uso(): void
    {
        $retirados = [
            'src/Core/Contactos',
            'src/Core/Roles',
            'src/Core/Permisos',
            'src/Core/Auditoria',
            'src/Core/Configuraciones',
            'src/Core/Preferencias',
            'src/Core/Sesiones',
            'src/Core/Usuarios',
        ];

        foreach ($retirados as $carpeta) {
            self::assertDirectoryDoesNotExist(base_path($carpeta), "Quedó la carpeta {$carpeta}");
        }

        self::assertFileDoesNotExist(base_path('src/Core/Domain/Repositories/TransactionManager.php'));
        self::assertFileDoesNotExist(base_path('src/Core/Infrastructure/Persistence/Mysql/PdoTransactionManager.php'));
        self::assertFileDoesNotExist(base_path('src/Core/Domain/Servicios/NombreBaseProductoStock.php'));
        self::assertFileDoesNotExist(base_path('src/Core/Domain/Servicios/FormatoImpresionComprobante.php'));
        self::assertTrue(class_exists('Ventas\\Productos\\Domain\\Servicios\\NombreBaseProductoStock'));
        self::assertTrue(class_exists('Ventas\\Configuracion\\Domain\\Servicios\\FormatoImpresionComprobante'));
        self::assertTrue(class_exists('Ventas\\Contactos\\Application\\BuscarContacto'));
        self::assertTrue(class_exists('Ventas\\Roles\\Application\\GuardarRol'));
        self::assertTrue(class_exists('Ventas\\Permisos\\Application\\VerificarPermisoSistema'));
        self::assertTrue(class_exists('Ventas\\Usuarios\\Application\\GuardarUsuarioCore'));
        self::assertTrue(interface_exists('Ventas\\Usuarios\\Domain\\Repositorios\\UsuarioRepository'));
        self::assertFalse(interface_exists('Ventas\\Usuarios\\Domain\\Repositorios\\UsuarioLegacyRepository'));
        self::assertFileDoesNotExist(base_path('src/Usuarios/Infrastructure/MySQLUsuarioRepository.php'));
        self::assertFileDoesNotExist(base_path('src/Usuarios/Domain/Entidades/Usuario.php'));
    }
}
