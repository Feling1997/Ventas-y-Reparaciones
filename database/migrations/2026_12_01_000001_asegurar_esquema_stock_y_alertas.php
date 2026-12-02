<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Columnas, índices y tabla de alertas leídas de Stock que antes se revisaban en cada carga de pantalla
 * (MySQLStockRepository::inicializarEsquemaStock / inicializarAlertasStock). No cambia nada si ya existen.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('stock')) {
            $this->asegurarColumnasStock();
            $this->asegurarIndice('stock', 'idx_stock_alerta_menu', 'ALTER TABLE stock ADD INDEX idx_stock_alerta_menu (activo, tipo_stock, cantidad, stock_minimo)');
        }

        if (Schema::hasTable('productos') && Schema::hasColumn('productos', 'id_stock')) {
            $this->asegurarIndice('productos', 'idx_productos_stock_activo', 'ALTER TABLE productos ADD INDEX idx_productos_stock_activo (id_stock, activo)');
        }

        if (Schema::hasTable('detalle_venta')) {
            $this->asegurarIndice('detalle_venta', 'idx_detalle_producto_venta', 'ALTER TABLE detalle_venta ADD INDEX idx_detalle_producto_venta (id_producto, id_venta)');
        }

        $this->asegurarAlertasLeidas();
    }

    public function down(): void
    {
        // Las columnas y la tabla ya existían antes de esta migración en las bases instaladas: no se quitan.
    }

    private function asegurarColumnasStock(): void
    {
        if (! Schema::hasColumn('stock', 'stock_minimo')) {
            DB::statement('ALTER TABLE stock ADD COLUMN stock_minimo DECIMAL(14,3) NOT NULL DEFAULT 0 AFTER cantidad');
        }

        if (! Schema::hasColumn('stock', 'stock_maximo')) {
            DB::statement('ALTER TABLE stock ADD COLUMN stock_maximo DECIMAL(14,3) NOT NULL DEFAULT 0 AFTER stock_minimo');
        }

        if (! Schema::hasColumn('stock', 'tipo_stock')) {
            DB::statement("ALTER TABLE stock ADD COLUMN tipo_stock VARCHAR(20) NOT NULL DEFAULT 'general' AFTER unidad");

            if (Schema::hasTable('productos')) {
                DB::statement("UPDATE stock s
                    INNER JOIN productos p ON p.id_stock = s.id
                    INNER JOIN (
                        SELECT id_stock, COUNT(*) AS total
                        FROM productos
                        WHERE id_stock IS NOT NULL
                        GROUP BY id_stock
                    ) c ON c.id_stock = s.id
                    SET s.tipo_stock = 'propio'
                    WHERE c.total = 1 AND LOWER(TRIM(s.nombre)) = LOWER(TRIM(p.nombre))");
            }
        }

        if (! Schema::hasColumn('stock', 'moneda_costo')) {
            DB::statement("ALTER TABLE stock ADD COLUMN moneda_costo VARCHAR(3) NOT NULL DEFAULT 'ARS' AFTER precio_costo");
        }

        if (! Schema::hasColumn('stock', 'costo_origen')) {
            DB::statement('ALTER TABLE stock ADD COLUMN costo_origen DECIMAL(14,4) NOT NULL DEFAULT 0 AFTER moneda_costo');
            DB::statement('UPDATE stock SET costo_origen = precio_costo');
        }
    }

    private function asegurarAlertasLeidas(): void
    {
        if (! Schema::hasTable('stock_alertas_leidas')) {
            DB::statement('CREATE TABLE stock_alertas_leidas (
                id INT AUTO_INCREMENT PRIMARY KEY,
                id_producto INT NOT NULL,
                fecha_lectura DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                usuario INT NOT NULL DEFAULT 0,
                cantidad_leida DECIMAL(14,3) NOT NULL DEFAULT 0,
                stock_minimo_leido DECIMAL(14,3) NOT NULL DEFAULT 0,
                UNIQUE KEY uq_stock_alerta_producto_usuario (id_producto, usuario),
                KEY idx_stock_alertas_producto (id_producto),
                KEY idx_stock_alertas_usuario (usuario)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        } else {
            if (! Schema::hasColumn('stock_alertas_leidas', 'cantidad_leida')) {
                DB::statement('ALTER TABLE stock_alertas_leidas ADD COLUMN cantidad_leida DECIMAL(14,3) NOT NULL DEFAULT 0 AFTER usuario');
            }

            if (! Schema::hasColumn('stock_alertas_leidas', 'stock_minimo_leido')) {
                DB::statement('ALTER TABLE stock_alertas_leidas ADD COLUMN stock_minimo_leido DECIMAL(14,3) NOT NULL DEFAULT 0 AFTER cantidad_leida');
            }
        }
    }

    private function asegurarIndice(string $tabla, string $indice, string $sql): void
    {
        $existe = DB::select("SHOW INDEX FROM `{$tabla}` WHERE Key_name = ?", [$indice]) !== [];

        if (! $existe) {
            DB::statement($sql);
        }
    }
};
