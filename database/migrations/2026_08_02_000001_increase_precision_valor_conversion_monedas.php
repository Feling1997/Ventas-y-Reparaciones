<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monedas', function (Blueprint $table): void {
            $table->decimal('valor_conversion', 65, 30)->default(1)->change();
        });
    }

    public function down(): void
    {
        Schema::table('monedas', function (Blueprint $table): void {
            $table->decimal('valor_conversion', 18, 6)->default(1)->change();
        });
    }
};
