<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('formas_pago')) {
            Schema::create('formas_pago', function (Blueprint $table): void {
                $table->id();
                $table->string('codigo', 30)->unique();
                $table->string('nombre', 60);
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        DB::table('formas_pago')->upsert([
            ['codigo' => 'EFECTIVO', 'nombre' => 'Efectivo', 'activo' => true],
            ['codigo' => 'TARJETA', 'nombre' => 'Tarjeta', 'activo' => true],
            ['codigo' => 'TRANSFERENCIA', 'nombre' => 'Transferencia', 'activo' => true],
            ['codigo' => 'QR', 'nombre' => 'QR', 'activo' => true],
        ], ['codigo'], ['nombre', 'activo']);

        if (Schema::hasTable('ventas')) {
            Schema::table('ventas', function (Blueprint $table): void {
                if (! Schema::hasColumn('ventas', 'tipo_comprobante')) {
                    $table->unsignedSmallInteger('tipo_comprobante')->default(97)->after('id_usuario');
                }
                if (! Schema::hasColumn('ventas', 'plan_pago')) {
                    $table->string('plan_pago', 30)->default('CONTADO')->after('tipo_comprobante');
                }
                if (! Schema::hasColumn('ventas', 'id_forma_pago')) {
                    $table->unsignedBigInteger('id_forma_pago')->nullable()->after('plan_pago');
                }
            });
        }

        if (! Schema::hasTable('ventas_pagos')) {
            Schema::create('ventas_pagos', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('id_venta')->nullable()->index();
                $table->unsignedBigInteger('id_cuenta')->nullable()->index();
                $table->unsignedBigInteger('id_cuota')->nullable()->index();
                $table->unsignedBigInteger('id_forma_pago')->index();
                $table->dateTime('fecha')->useCurrent();
                $table->decimal('importe', 14, 2);
                $table->decimal('saldo_anterior', 14, 2)->default(0);
                $table->decimal('saldo_nuevo', 14, 2)->default(0);
                $table->unsignedBigInteger('id_usuario')->index();
                $table->string('tipo_tarjeta', 20)->nullable();
                $table->unsignedInteger('cuotas_tarjeta')->nullable();
                $table->text('observacion')->nullable();
                $table->timestamps();
            });
        }

        $this->ampliarCuentasCorrientes();
        $this->crearHistorial();
        $this->sembrarConfiguracion();
    }

    public function down(): void
    {
        Schema::dropIfExists('cuentas_corrientes_historial');

        if (Schema::hasTable('cuentas_corrientes_cuotas') && Schema::hasColumn('cuentas_corrientes_cuotas', 'saldo_pendiente')) {
            Schema::table('cuentas_corrientes_cuotas', function (Blueprint $table): void {
                $table->dropColumn('saldo_pendiente');
            });
        }

        if (Schema::hasTable('cuentas_corrientes')) {
            Schema::table('cuentas_corrientes', function (Blueprint $table): void {
                $table->dropColumn(['importe_financiado', 'saldo_inicial', 'fecha_inicio', 'observaciones', 'tipo_interes', 'porcentaje_interes', 'id_usuario']);
            });
        }

        Schema::dropIfExists('ventas_pagos');

        if (Schema::hasTable('ventas')) {
            Schema::table('ventas', function (Blueprint $table): void {
                $table->dropColumn(['tipo_comprobante', 'plan_pago', 'id_forma_pago']);
            });
        }

        Schema::dropIfExists('formas_pago');
    }

    private function ampliarCuentasCorrientes(): void
    {
        if (Schema::hasTable('cuentas_corrientes')) {
            Schema::table('cuentas_corrientes', function (Blueprint $table): void {
                if (! Schema::hasColumn('cuentas_corrientes', 'importe_financiado')) {
                    $table->decimal('importe_financiado', 14, 2)->default(0)->after('concepto');
                }
                if (! Schema::hasColumn('cuentas_corrientes', 'saldo_inicial')) {
                    $table->decimal('saldo_inicial', 14, 2)->default(0)->after('importe_financiado');
                }
                if (! Schema::hasColumn('cuentas_corrientes', 'fecha_inicio')) {
                    $table->date('fecha_inicio')->nullable()->after('saldo');
                }
                if (! Schema::hasColumn('cuentas_corrientes', 'observaciones')) {
                    $table->text('observaciones')->nullable()->after('fecha_inicio');
                }
                if (! Schema::hasColumn('cuentas_corrientes', 'tipo_interes')) {
                    $table->string('tipo_interes', 20)->default('TOTAL')->after('observaciones');
                }
                if (! Schema::hasColumn('cuentas_corrientes', 'porcentaje_interes')) {
                    $table->decimal('porcentaje_interes', 8, 4)->default(0)->after('tipo_interes');
                }
                if (! Schema::hasColumn('cuentas_corrientes', 'id_usuario')) {
                    $table->unsignedBigInteger('id_usuario')->nullable()->after('porcentaje_interes');
                }
            });

            DB::table('cuentas_corrientes')->where('importe_financiado', 0)->update([
                'importe_financiado' => DB::raw('total'),
                'saldo_inicial' => DB::raw('total'),
                'fecha_inicio' => DB::raw('DATE(creado_en)'),
            ]);
        }

        if (Schema::hasTable('cuentas_corrientes_cuotas') && ! Schema::hasColumn('cuentas_corrientes_cuotas', 'saldo_pendiente')) {
            Schema::table('cuentas_corrientes_cuotas', function (Blueprint $table): void {
                $table->decimal('saldo_pendiente', 14, 2)->default(0)->after('pagado');
            });
            DB::table('cuentas_corrientes_cuotas')->update([
                'saldo_pendiente' => DB::raw('GREATEST(0, monto - pagado)'),
            ]);
        }
    }

    private function crearHistorial(): void
    {
        if (! Schema::hasTable('cuentas_corrientes_historial')) {
            Schema::create('cuentas_corrientes_historial', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('id_cuenta')->index();
                $table->unsignedBigInteger('id_pago')->nullable()->index();
                $table->dateTime('fecha')->useCurrent();
                $table->string('evento', 40);
                $table->decimal('importe', 14, 2)->default(0);
                $table->decimal('saldo_anterior', 14, 2);
                $table->decimal('saldo_nuevo', 14, 2);
                $table->unsignedBigInteger('id_usuario')->nullable()->index();
                $table->unsignedBigInteger('id_forma_pago')->nullable()->index();
                $table->text('observacion')->nullable();
                $table->timestamp('creado_en')->useCurrent();
            });
        }
    }

    private function sembrarConfiguracion(): void
    {
        if (Schema::hasTable('configuraciones')) {
            DB::table('configuraciones')->upsert([
                ['clave' => 'ventas_interes_predeterminado', 'valor' => '0', 'tipo' => 'numero', 'grupo' => 'ventas'],
                ['clave' => 'ventas_tipo_interes_predeterminado', 'valor' => 'TOTAL', 'tipo' => 'texto', 'grupo' => 'ventas'],
                ['clave' => 'ventas_cuotas_maximas', 'valor' => '12', 'tipo' => 'numero', 'grupo' => 'ventas'],
                ['clave' => 'ventas_aviso_vencimiento_dias', 'valor' => '3', 'tipo' => 'numero', 'grupo' => 'ventas'],
                ['clave' => 'ventas_opciones_alerta_dias', 'valor' => '0,1,3,7,15,30', 'tipo' => 'texto', 'grupo' => 'ventas'],
            ], ['clave'], ['tipo', 'grupo']);
        }
    }
};
