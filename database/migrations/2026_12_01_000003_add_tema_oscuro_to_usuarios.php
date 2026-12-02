<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** UI-040: cada usuario guarda si usa el modo oscuro. */
return new class extends Migration
{
    public function up(): void
    {
        if (
            Schema::connection('sistema_core')->hasTable('usuarios')
            && ! Schema::connection('sistema_core')->hasColumn('usuarios', 'tema_oscuro')
        ) {
            Schema::connection('sistema_core')->table('usuarios', function (Blueprint $table): void {
                $table->boolean('tema_oscuro')->default(false);
            });
        }
    }

    public function down(): void
    {
        if (
            Schema::connection('sistema_core')->hasTable('usuarios')
            && Schema::connection('sistema_core')->hasColumn('usuarios', 'tema_oscuro')
        ) {
            Schema::connection('sistema_core')->table('usuarios', function (Blueprint $table): void {
                $table->dropColumn('tema_oscuro');
            });
        }
    }
};
