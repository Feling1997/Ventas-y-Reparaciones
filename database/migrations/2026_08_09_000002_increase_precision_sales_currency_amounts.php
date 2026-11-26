<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table): void {
            $table->decimal('total', 65, 30)->change();
        });

        Schema::table('detalle_venta', function (Blueprint $table): void {
            $table->decimal('precio_unit', 65, 30)->change();
            $table->decimal('costo_unit', 65, 30)->change();
            $table->decimal('subtotal', 65, 30)->change();
        });

        Schema::table('ventas_pagos', function (Blueprint $table): void {
            $table->decimal('importe', 65, 30)->change();
            $table->decimal('saldo_anterior', 65, 30)->change();
            $table->decimal('saldo_nuevo', 65, 30)->change();
        });

        Schema::table('cuentas_corrientes', function (Blueprint $table): void {
            $table->decimal('importe_financiado', 65, 30)->change();
            $table->decimal('importe_interes', 65, 30)->change();
            $table->decimal('saldo_inicial', 65, 30)->change();
            $table->decimal('total', 65, 30)->change();
            $table->decimal('saldo', 65, 30)->change();
        });

        Schema::table('cuentas_corrientes_cuotas', function (Blueprint $table): void {
            $table->decimal('monto', 65, 30)->change();
            $table->decimal('saldo_pendiente', 65, 30)->change();
        });

        Schema::table('cuentas_corrientes_historial', function (Blueprint $table): void {
            $table->decimal('importe', 65, 30)->change();
            $table->decimal('saldo_anterior', 65, 30)->change();
            $table->decimal('saldo_nuevo', 65, 30)->change();
        });
    }

    public function down(): void
    {
        Schema::table('ventas', function (Blueprint $table): void {
            $table->decimal('total', 12, 2)->change();
        });

        Schema::table('detalle_venta', function (Blueprint $table): void {
            $table->decimal('precio_unit', 12, 2)->change();
            $table->decimal('costo_unit', 14, 2)->change();
            $table->decimal('subtotal', 12, 2)->change();
        });

        Schema::table('ventas_pagos', function (Blueprint $table): void {
            $table->decimal('importe', 14, 2)->change();
            $table->decimal('saldo_anterior', 14, 2)->change();
            $table->decimal('saldo_nuevo', 14, 2)->change();
        });

        Schema::table('cuentas_corrientes', function (Blueprint $table): void {
            $table->decimal('importe_financiado', 14, 2)->change();
            $table->decimal('importe_interes', 14, 2)->change();
            $table->decimal('saldo_inicial', 14, 2)->change();
            $table->decimal('total', 14, 2)->change();
            $table->decimal('saldo', 14, 2)->change();
        });

        Schema::table('cuentas_corrientes_cuotas', function (Blueprint $table): void {
            $table->decimal('monto', 14, 2)->change();
            $table->decimal('saldo_pendiente', 14, 2)->change();
        });

        Schema::table('cuentas_corrientes_historial', function (Blueprint $table): void {
            $table->decimal('importe', 14, 2)->change();
            $table->decimal('saldo_anterior', 14, 2)->change();
            $table->decimal('saldo_nuevo', 14, 2)->change();
        });
    }
};
