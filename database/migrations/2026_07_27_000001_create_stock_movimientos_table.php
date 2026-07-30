<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stock_movimientos')) {
            Schema::create('stock_movimientos', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('id_stock');
                $table->decimal('stock_anterior', 14, 3);
                $table->decimal('ajuste', 14, 3);
                $table->decimal('stock_final', 14, 3);
                $table->text('motivo')->nullable();
                $table->unsignedBigInteger('id_usuario')->default(0);
                $table->timestamp('creado_en')->useCurrent();
                $table->index(['id_stock', 'creado_en'], 'idx_stock_movimientos_stock_fecha');
                $table->index('id_usuario', 'idx_stock_movimientos_usuario');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movimientos');
    }
};
