<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cuentas_corrientes', function (Blueprint $table): void {
            if (! Schema::hasColumn('cuentas_corrientes', 'importe_interes')) {
                $table->decimal('importe_interes', 14, 2)->default(0)->after('importe_financiado');
            }

            if (! Schema::hasColumn('cuentas_corrientes', 'modalidad_vencimiento')) {
                $table->string('modalidad_vencimiento', 20)->default('INTERVALO')->after('porcentaje_interes');
            }

            if (! Schema::hasColumn('cuentas_corrientes', 'intervalo_cantidad')) {
                $table->unsignedInteger('intervalo_cantidad')->default(1)->after('modalidad_vencimiento');
            }

            if (! Schema::hasColumn('cuentas_corrientes', 'intervalo_unidad')) {
                $table->string('intervalo_unidad', 20)->default('MESES')->after('intervalo_cantidad');
            }

            if (! Schema::hasColumn('cuentas_corrientes', 'dia_fijo')) {
                $table->unsignedTinyInteger('dia_fijo')->nullable()->after('intervalo_unidad');
            }
        });
    }

    public function down(): void
    {
        $columnas = [
            'importe_interes',
            'modalidad_vencimiento',
            'intervalo_cantidad',
            'intervalo_unidad',
            'dia_fijo',
        ];
        $columnasExistentes = array_values(array_filter(
            $columnas,
            static fn (string $columna): bool => Schema::hasColumn('cuentas_corrientes', $columna)
        ));

        if ($columnasExistentes !== []) {
            Schema::table('cuentas_corrientes', function (Blueprint $table) use ($columnasExistentes): void {
                $table->dropColumn($columnasExistentes);
            });
        }
    }
};
