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
            if (! Schema::hasColumn('cuentas_corrientes_recibos', 'estado')) {
                $table->string('estado', 20)->default('VIGENTE')->after('observacion');
                $table->index('estado', 'idx_cc_recibos_estado');
            }

            if (! Schema::hasColumn('cuentas_corrientes_recibos', 'anulado_en')) {
                $table->dateTime('anulado_en')->nullable()->after('estado');
            }

            if (! Schema::hasColumn('cuentas_corrientes_recibos', 'id_usuario_anulacion')) {
                $table->unsignedBigInteger('id_usuario_anulacion')->nullable()->after('anulado_en');
                $table->index('id_usuario_anulacion', 'idx_cc_recibos_usuario_anulacion');
            }

            if (! Schema::hasColumn('cuentas_corrientes_recibos', 'motivo_anulacion')) {
                $table->string('motivo_anulacion', 500)->nullable()->after('id_usuario_anulacion');
            }
        });
    }

    public function down(): void
    {
        Schema::table('cuentas_corrientes_recibos', function (Blueprint $table): void {
            if (Schema::hasColumn('cuentas_corrientes_recibos', 'motivo_anulacion')) {
                $table->dropColumn('motivo_anulacion');
            }

            if (Schema::hasColumn('cuentas_corrientes_recibos', 'id_usuario_anulacion')) {
                $table->dropIndex('idx_cc_recibos_usuario_anulacion');
                $table->dropColumn('id_usuario_anulacion');
            }

            if (Schema::hasColumn('cuentas_corrientes_recibos', 'anulado_en')) {
                $table->dropColumn('anulado_en');
            }

            if (Schema::hasColumn('cuentas_corrientes_recibos', 'estado')) {
                $table->dropIndex('idx_cc_recibos_estado');
                $table->dropColumn('estado');
            }
        });
    }
};
