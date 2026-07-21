<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('presupuestos')) {
            Schema::table('presupuestos', function (Blueprint $table): void {
                if (! Schema::hasColumn('presupuestos', 'id_lista_precio')) {
                    $table->unsignedInteger('id_lista_precio')->nullable()->after('id_usuario');
                }
                if (! Schema::hasColumn('presupuestos', 'plan_pago')) {
                    $table->string('plan_pago', 30)->default('CONTADO')->after('id_lista_precio');
                }
                if (! Schema::hasColumn('presupuestos', 'id_forma_pago')) {
                    $table->unsignedBigInteger('id_forma_pago')->nullable()->after('plan_pago');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('presupuestos')) {
            Schema::table('presupuestos', function (Blueprint $table): void {
                $columnas = array_filter(
                    ['id_lista_precio', 'plan_pago', 'id_forma_pago'],
                    static fn (string $columna): bool => Schema::hasColumn('presupuestos', $columna)
                );
                $table->dropColumn($columnas);
            });
        }
    }
};
