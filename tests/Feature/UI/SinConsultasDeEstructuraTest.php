<?php

declare(strict_types=1);

namespace Tests\Feature\UI;

use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * DEC-2026-12-01-02: la estructura de las tablas se arma con migraciones, no al cargar las pantallas.
 */
final class SinConsultasDeEstructuraTest extends TestCase
{
    public function test_ningun_repositorio_revisa_la_estructura_de_las_tablas(): void
    {
        $this->assertFileDoesNotExist(base_path('src/Stock/Application/InicializarAlertasStock.php'));
        $this->assertFileDoesNotExist(base_path('src/Stock/Application/InicializarEsquemaStock.php'));
        $this->assertFileDoesNotExist(base_path('src/Ventas/Application/InicializarEsquemaVentas.php'));
        $this->assertFileDoesNotExist(base_path('src/ListasPrecios/Application/InicializarEsquemaListasPrecios.php'));
        $this->assertFileDoesNotExist(base_path('src/Clientes/Application/InicializarEsquemaClientesFiscales.php'));
        $this->assertFileDoesNotExist(base_path('src/Configuracion/Application/InicializarEsquemaConfiguracion.php'));

        $archivos = [
            'src/Stock/Infrastructure/MySQLStockRepository.php',
            'src/Stock/UI/StockPantalla.php',
            'src/Ventas/Infrastructure/MySQLVentaRepository.php',
            'src/ListasPrecios/Infrastructure/MySQLListaPrecioRepository.php',
            'src/Clientes/Infrastructure/MySQLClienteRepository.php',
        ];

        foreach ($archivos as $archivo) {
            $contenido = (string) file_get_contents(base_path($archivo));
            $this->assertStringNotContainsString('SHOW COLUMNS', $contenido, $archivo);
            $this->assertStringNotContainsString('SHOW TABLES', $contenido, $archivo);
            $this->assertStringNotContainsString('ALTER TABLE', $contenido, $archivo);
        }
    }

    public function test_la_migracion_dejo_las_columnas_y_la_tabla_de_alertas(): void
    {
        $this->assertTrue(Schema::hasColumns('stock', ['stock_minimo', 'stock_maximo', 'tipo_stock', 'moneda_costo', 'costo_origen']));
        $this->assertTrue(Schema::hasColumns('stock_alertas_leidas', ['id_producto', 'usuario', 'cantidad_leida', 'stock_minimo_leido']));
        $this->assertTrue(Schema::hasColumn('detalle_venta', 'costo_unit'));
        $this->assertTrue(Schema::hasColumns('producto_precios', ['id_producto', 'id_lista', 'porcentaje', 'precio']));
        $this->assertTrue(Schema::hasTable('historial_precios'));
        $this->assertTrue(Schema::hasColumn('clientes', 'id_lista_precio'));
    }
}
