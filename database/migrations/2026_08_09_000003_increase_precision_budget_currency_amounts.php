<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE presupuestos MODIFY total DECIMAL(65,30) NOT NULL DEFAULT 0');
        DB::statement('ALTER TABLE detalle_presupuesto MODIFY precio_unit DECIMAL(65,30) NOT NULL');
        DB::statement('ALTER TABLE detalle_presupuesto MODIFY subtotal DECIMAL(65,30) NOT NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE detalle_presupuesto MODIFY subtotal DECIMAL(10,2) NOT NULL');
        DB::statement('ALTER TABLE detalle_presupuesto MODIFY precio_unit DECIMAL(10,2) NOT NULL');
        DB::statement('ALTER TABLE presupuestos MODIFY total DECIMAL(10,2) NOT NULL DEFAULT 0');
    }
};
