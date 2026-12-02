<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Lo que armaban InicializarEsquemaVentas e InicializarEsquemaListasPrecios (ya borrados): costo en el detalle de venta,
 * tablas de listas de precios con la lista base «Costo» y la lista de precios del cliente. No cambia nada si ya existen.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('detalle_venta') && ! Schema::hasColumn('detalle_venta', 'costo_unit')) {
            DB::statement('ALTER TABLE detalle_venta ADD COLUMN costo_unit DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER precio_unit');
        }

        $this->asegurarListasPrecios();
        $this->asegurarProductoPrecios();
        $this->asegurarHistorialPrecios();
        $this->asegurarListaBase('Costo');

        if (Schema::hasTable('clientes') && ! Schema::hasColumn('clientes', 'id_lista_precio')) {
            DB::statement('ALTER TABLE clientes ADD COLUMN id_lista_precio INT NULL AFTER email');
        }
    }

    public function down(): void
    {
        // Las tablas y columnas ya existían antes de esta migración en las bases instaladas: no se quitan.
    }

    private function asegurarListasPrecios(): void
    {
        if (! Schema::hasTable('listas_precios')) {
            DB::statement("CREATE TABLE listas_precios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                nombre VARCHAR(80) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        } else {
            if (! Schema::hasColumn('listas_precios', 'nombre')) {
                DB::statement("ALTER TABLE listas_precios ADD COLUMN nombre VARCHAR(80) NOT NULL DEFAULT '' AFTER id");
            }

            if (! Schema::hasColumn('listas_precios', 'activo')) {
                DB::statement('ALTER TABLE listas_precios ADD COLUMN activo TINYINT(1) NOT NULL DEFAULT 1 AFTER nombre');
            }

            if (! Schema::hasColumn('listas_precios', 'creado_en')) {
                DB::statement('ALTER TABLE listas_precios ADD COLUMN creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP');
            }
        }
    }

    private function asegurarProductoPrecios(): void
    {
        if (! Schema::hasTable('producto_precios')) {
            DB::statement('CREATE TABLE producto_precios (
                id_producto INT NOT NULL,
                id_lista INT NOT NULL,
                porcentaje DECIMAL(12,4) NOT NULL DEFAULT 0,
                precio DECIMAL(14,2) NOT NULL DEFAULT 0,
                PRIMARY KEY (id_producto, id_lista)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        } else {
            if (! Schema::hasColumn('producto_precios', 'porcentaje')) {
                DB::statement('ALTER TABLE producto_precios ADD COLUMN porcentaje DECIMAL(12,4) NOT NULL DEFAULT 0 AFTER id_lista');
            }

            if (! Schema::hasColumn('producto_precios', 'precio')) {
                DB::statement('ALTER TABLE producto_precios ADD COLUMN precio DECIMAL(14,2) NOT NULL DEFAULT 0 AFTER porcentaje');
            }
        }
    }

    private function asegurarHistorialPrecios(): void
    {
        if (! Schema::hasTable('historial_precios')) {
            DB::statement("CREATE TABLE historial_precios (
                id INT AUTO_INCREMENT PRIMARY KEY,
                id_producto INT NOT NULL,
                id_lista INT NOT NULL,
                precio_anterior DECIMAL(14,2) NOT NULL DEFAULT 0,
                precio_nuevo DECIMAL(14,2) NOT NULL DEFAULT 0,
                origen VARCHAR(40) NOT NULL DEFAULT 'manual',
                creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                KEY idx_historial_precios_fecha (creado_en),
                KEY idx_historial_precios_lista (id_lista),
                KEY idx_historial_precios_producto (id_producto)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
        }
    }

    private function asegurarListaBase(string $nombre): void
    {
        $existe = DB::table('listas_precios')->whereRaw('LOWER(nombre) = LOWER(?)', [$nombre])->exists();

        if (! $existe) {
            DB::table('listas_precios')->insert(['nombre' => $nombre, 'activo' => 1]);
        }
    }
};
