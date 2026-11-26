<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var string[] */
    private const TABLAS = [
        'ventas',
        'presupuestos',
        'cuentas_corrientes',
        'cuentas_corrientes_recibos',
        'historial_precios',
    ];

    public function up(): void
    {
        foreach (self::TABLAS as $tabla) {
            $this->agregarContexto($tabla);
        }

        $this->completarContextoHistorico();
    }

    public function down(): void
    {
        foreach (array_reverse(self::TABLAS) as $tabla) {
            $this->eliminarContexto($tabla);
        }
    }

    private function agregarContexto(string $tabla): void
    {
        Schema::table($tabla, function (Blueprint $table): void {
            $table->foreignId('moneda_id')
                ->nullable()
                ->constrained('monedas')
                ->nullOnDelete();
            $table->string('moneda_codigo', 3)->nullable();
            $table->string('moneda_nombre', 60)->nullable();
            $table->string('moneda_simbolo', 10)->nullable();
            $table->unsignedTinyInteger('moneda_decimales')->nullable();
            $table->string('moneda_separador_decimal', 1)->nullable();
            $table->string('moneda_separador_miles', 1)->nullable();
            $table->string('moneda_posicion_simbolo', 10)->nullable();
        });
    }

    private function completarContextoHistorico(): void
    {
        $monedaId = DB::table('monedas')->where('codigo', 'ARS')->value('id');
        $contexto = [
            'moneda_id' => is_numeric($monedaId) ? (int) $monedaId : null,
            'moneda_codigo' => 'ARS',
            'moneda_nombre' => 'Peso argentino',
            'moneda_simbolo' => '$',
            'moneda_decimales' => 2,
            'moneda_separador_decimal' => ',',
            'moneda_separador_miles' => '.',
            'moneda_posicion_simbolo' => 'antes',
        ];

        foreach (self::TABLAS as $tabla) {
            DB::table($tabla)->whereNull('moneda_codigo')->update($contexto);
        }
    }

    private function eliminarContexto(string $tabla): void
    {
        Schema::table($tabla, function (Blueprint $table): void {
            $table->dropForeign(['moneda_id']);
            $table->dropColumn([
                'moneda_id',
                'moneda_codigo',
                'moneda_nombre',
                'moneda_simbolo',
                'moneda_decimales',
                'moneda_separador_decimal',
                'moneda_separador_miles',
                'moneda_posicion_simbolo',
            ]);
        });
    }
};
