<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ventas') && ! Schema::hasColumn('ventas', 'id_lista_precio')) {
            Schema::table('ventas', function (Blueprint $table): void {
                $table->unsignedInteger('id_lista_precio')->nullable()->after('id_forma_pago');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ventas') && Schema::hasColumn('ventas', 'id_lista_precio')) {
            Schema::table('ventas', function (Blueprint $table): void {
                $table->dropColumn('id_lista_precio');
            });
        }
    }
};
