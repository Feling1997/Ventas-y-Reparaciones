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
            'exportaciones-reporte' => [
                'exportaciones::reporte',
                'src/Exportaciones/UI/Views/reporte.blade.php',
                'exportaciones.reportes.mostrar',
                'Ventas\\Exportaciones\\UI\\Http\\Controllers\\ExportacionesController',
                'resources/views/exportaciones/reporte.blade.php',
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
            'cuentas-corrientes-recibo' => [
                'cuentas-corrientes::recibo',
                'src/CuentasCorrientes/UI/Views/recibo.blade.php',
                'cuentas-corrientes.recibo',
                'Ventas\\CuentasCorrientes\\UI\\Http\\Controllers\\CuentasCorrientesController',
                'resources/views/cuentas-corrientes/recibo.blade.php',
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
        $rutasAnonimas = array_column(Blade::getAnonymousComponentPaths(), 'path');

        self::assertContains(base_path('src/Core/UI/Views/components'), $rutasAnonimas);
        // El encabezado del comercio lo siguen usando los tickets, el recibo y los reportes imprimibles.
        self::assertTrue(view()->exists('core::components.encabezado-comercio-ventas'));
        self::assertFileDoesNotExist(base_path('resources/views/layouts/app.blade.php'));

        // UI-004: se retiró el layout AdminLTE y las piezas que solo usaba él.
        self::assertFalse(view()->exists('core::layouts.app'));
        foreach (['alerta-global', 'badge-tipo-stock', 'comprobante-flotante', 'impresion-directa', 'listado-ajax', 'tabla-encabezado-ordenable'] as $componente) {
            self::assertFileDoesNotExist(base_path('src/Core/UI/Views/components/' . $componente . '.blade.php'), $componente);
        }
        self::assertFileDoesNotExist(base_path('public/js/operaciones-erp.js'));
        self::assertDirectoryDoesNotExist(base_path('public/vendor/adminlte4'));
        self::assertDirectoryDoesNotExist(base_path('tools/adminlte4'));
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
