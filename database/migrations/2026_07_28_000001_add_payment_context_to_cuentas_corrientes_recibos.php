<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cuentas_corrientes_recibos', function (Blueprint $table): void {
            if (! Schema::hasColumn('cuentas_corrientes_recibos', 'id_pago')) {
                $table->unsignedBigInteger('id_pago')->nullable()->after('id_cliente');
                $table->index('id_pago', 'idx_cc_recibos_pago');
            }

            if (! Schema::hasColumn('cuentas_corrientes_recibos', 'id_usuario')) {
                $table->unsignedBigInteger('id_usuario')->default(0)->after('id_pago');
                $table->index('id_usuario', 'idx_cc_recibos_usuario');
            }

            if (! Schema::hasColumn('cuentas_corrientes_recibos', 'saldo_favor_generado')) {
                $table->decimal('saldo_favor_generado', 14, 2)->default(0)->after('monto');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cuentas_corrientes_recibos', function (Blueprint $table): void {
            if (Schema::hasColumn('cuentas_corrientes_recibos', 'saldo_favor_generado')) {
                $table->dropColumn('saldo_favor_generado');
            }

            if (Schema::hasColumn('cuentas_corrientes_recibos', 'id_usuario')) {
                $table->dropIndex('idx_cc_recibos_usuario');
                $table->dropColumn('id_usuario');
            }

            if (Schema::hasColumn('cuentas_corrientes_recibos', 'id_pago')) {
                $table->dropIndex('idx_cc_recibos_pago');
                $table->dropColumn('id_pago');
            }
        });
    }
};
