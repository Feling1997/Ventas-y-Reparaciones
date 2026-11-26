<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('monedas', function (Blueprint $table): void {
            $table->id();
            $table->string('nombre', 60);
            $table->string('codigo', 3)->unique();
            $table->string('simbolo', 10);
            $table->decimal('valor_conversion', 18, 6)->default(1);
            $table->boolean('activa')->default(true);
            $table->boolean('es_base')->default(false);
            $table->timestamps();
        });

        DB::table('monedas')->insert([
            [
                'nombre' => 'Peso Argentino',
                'codigo' => 'ARS',
                'simbolo' => '$',
                'valor_conversion' => 1,
                'activa' => true,
                'es_base' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nombre' => 'Dólar',
                'codigo' => 'USD',
                'simbolo' => 'US$',
                'valor_conversion' => 1220,
                'activa' => true,
                'es_base' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nombre' => 'Real',
                'codigo' => 'BRL',
                'simbolo' => 'R$',
                'valor_conversion' => 230,
                'activa' => true,
                'es_base' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'nombre' => 'Guaraní',
                'codigo' => 'PYG',
                'simbolo' => '₲',
                'valor_conversion' => 0.17,
                'activa' => true,
                'es_base' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('monedas');
    }
};