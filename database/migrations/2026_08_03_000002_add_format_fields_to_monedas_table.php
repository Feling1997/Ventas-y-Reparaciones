<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('monedas', function (Blueprint $table): void {
            $table->unsignedTinyInteger('decimales')->default(2)->after('simbolo');
            $table->string('separador_decimal', 1)->default(',')->after('decimales');
            $table->string('separador_miles', 1)->default('.')->after('separador_decimal');
            $table->string('posicion_simbolo', 10)->default('antes')->after('separador_miles');
        });
        DB::table('monedas')->whereIn('codigo', ['JPY', 'PYG'])->update(['decimales' => 0]);
        DB::table('monedas')->whereIn('codigo', ['BTC', 'ETH'])->update(['decimales' => 8]);
    }

    public function down(): void
    {
        Schema::table('monedas', function (Blueprint $table): void {
            $table->dropColumn([
                'decimales',
                'separador_decimal',
                'separador_miles',
                'posicion_simbolo',
            ]);
        });
    }
};
