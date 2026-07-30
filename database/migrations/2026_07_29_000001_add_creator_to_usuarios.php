<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::connection('sistema_core')->hasTable('usuarios')
            && !Schema::connection('sistema_core')->hasColumn('usuarios', 'creado_por_usuario_id')
        ) {
            Schema::connection('sistema_core')->table('usuarios', function (Blueprint $table): void {
                $table->unsignedBigInteger('creado_por_usuario_id')->nullable()->index()->after('usuario_legacy_id');
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::connection('sistema_core')->hasTable('usuarios')
            && Schema::connection('sistema_core')->hasColumn('usuarios', 'creado_por_usuario_id')
        ) {
            Schema::connection('sistema_core')->table('usuarios', function (Blueprint $table): void {
                $table->dropColumn('creado_por_usuario_id');
            });
        }
    }
};
