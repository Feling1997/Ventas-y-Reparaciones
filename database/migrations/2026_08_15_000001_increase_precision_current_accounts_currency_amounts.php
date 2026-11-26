<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cuentas_corrientes_cuotas', function (Blueprint $table): void {
            $table->decimal('pagado', 65, 30)->default(0)->change();
        });

        Schema::table('cuentas_corrientes_recibos', function (Blueprint $table): void {
            $table->decimal('monto', 65, 30)->default(0)->change();
            $table->decimal('saldo_favor_generado', 65, 30)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('cuentas_corrientes_cuotas', function (Blueprint $table): void {
            $table->decimal('pagado', 14, 2)->default(0)->change();
        });

        Schema::table('cuentas_corrientes_recibos', function (Blueprint $table): void {
            $table->decimal('monto', 14, 2)->default(0)->change();
            $table->decimal('saldo_favor_generado', 14, 2)->default(0)->change();
        });
    }
};
