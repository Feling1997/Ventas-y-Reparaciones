<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->decimal('precio_final', 65, 30)->default(0)->change();
        });
        Schema::table('producto_precios', function (Blueprint $table): void {
            $table->decimal('precio', 65, 30)->default(0)->change();
        });
        Schema::table('stock', function (Blueprint $table): void {
            $table->decimal('precio_costo', 65, 30)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table): void {
            $table->decimal('precio_final', 12, 2)->default(0)->change();
        });
        Schema::table('producto_precios', function (Blueprint $table): void {
            $table->decimal('precio', 14, 2)->default(0)->change();
        });
        Schema::table('stock', function (Blueprint $table): void {
            $table->decimal('precio_costo', 12, 2)->default(0)->change();
        });
    }
};
