<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    protected $connection = 'sistema_reparaciones';

    public function up(): void
    {
        if (!Schema::connection($this->connection)->hasColumn('reparaciones', 'prioridad')) {
            Schema::connection($this->connection)->table('reparaciones', function (Blueprint $table): void {
                $table->string('prioridad', 20)->default('NORMAL')->after('estado_id');
                $table->index('prioridad');
            });
        }

        if (!Schema::connection($this->connection)->hasColumn('reparaciones', 'fecha_estimada')) {
            Schema::connection($this->connection)->table('reparaciones', function (Blueprint $table): void {
                $table->timestamp('fecha_estimada')->nullable()->after('fecha_ingreso');
                $table->index('fecha_estimada');
            });
        }
    }

    public function down(): void
    {
    }
};
