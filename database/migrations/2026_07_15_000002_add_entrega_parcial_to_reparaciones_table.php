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
        if (! Schema::connection($this->connection)->hasColumn('reparaciones', 'entrega_parcial')) {
            Schema::connection($this->connection)->table('reparaciones', function (Blueprint $table): void {
                $table->decimal('entrega_parcial', 15, 2)->default(0)->after('precio');
            });
        }
    }

    public function down(): void
    {
        if (Schema::connection($this->connection)->hasColumn('reparaciones', 'entrega_parcial')) {
            Schema::connection($this->connection)->table('reparaciones', function (Blueprint $table): void {
                $table->dropColumn('entrega_parcial');
            });
        }
    }
};
