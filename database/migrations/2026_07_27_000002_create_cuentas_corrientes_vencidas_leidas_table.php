<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('cuentas_corrientes_vencidas_leidas')) {
            Schema::create('cuentas_corrientes_vencidas_leidas', function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('id_cuota');
                $table->unsignedBigInteger('id_usuario')->default(0);
                $table->timestamp('leido_en')->useCurrent();
                $table->unique(
                    ['id_cuota', 'id_usuario'],
                    'uq_cuentas_vencidas_cuota_usuario'
                );
                $table->index('id_usuario', 'idx_cuentas_vencidas_usuario');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('cuentas_corrientes_vencidas_leidas');
    }
};
