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
        if (!Schema::connection($this->connection)->hasColumn('reparaciones', 'pin_telefono')) {
            Schema::connection($this->connection)->table('reparaciones', function (Blueprint $table): void {
                $table->text('pin_telefono')->nullable()->after('cliente_telefono');
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection($this->connection)->hasColumn('reparaciones', 'pin_telefono')) {
            Schema::connection($this->connection)->table('reparaciones', function (Blueprint $table): void {
                $table->dropColumn('pin_telefono');
            });
        }
    }
};