<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const INDICE_DOCUMENTO = 'uq_clientes_documento_normalizado';

    public function up(): void
    {
        if (! Schema::hasTable('clientes')) {
            $this->crearTabla();
        } else {
            $this->auditarDuplicados();
            $this->agregarColumnas();
            $this->migrarDocumentos();
            $this->eliminarDocumentoLegado();
        }

        $this->asegurarIndiceDocumento();
        $this->asegurarConsumidorFinal();
    }

    public function down(): void
    {
        if (Schema::hasTable('clientes')) {
            if ($this->indiceExiste(self::INDICE_DOCUMENTO)) {
                Schema::table('clientes', function (Blueprint $table): void {
                    $table->dropUnique(self::INDICE_DOCUMENTO);
                });
            }

            if (! Schema::hasColumn('clientes', 'dni')) {
                Schema::table('clientes', function (Blueprint $table): void {
                    $table->string('dni', 30)->nullable();
                });
            }

            if (Schema::hasColumn('clientes', 'numero_documento')) {
                DB::table('clientes')->update(['dni' => DB::raw('numero_documento')]);
            }

            if (! $this->indiceExiste('uq_cliente_dni')) {
                Schema::table('clientes', function (Blueprint $table): void {
                    $table->unique('dni', 'uq_cliente_dni');
                });
            }

            $this->eliminarColumnasComerciales();
        }
    }

    private function crearTabla(): void
    {
        Schema::create('clientes', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('nombre', 120);
            $table->string('apellido', 120)->default('');
            $table->string('razon_social', 180)->nullable();
            $table->string('tipo_documento', 10)->default('DNI');
            $table->string('numero_documento', 30)->nullable();
            $table->string('numero_documento_normalizado', 20)->nullable();
            $table->string('telefono', 50)->nullable();
            $table->string('celular', 50)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('direccion', 200)->nullable();
            $table->string('ciudad', 100)->nullable();
            $table->string('provincia', 100)->nullable();
            $table->string('codigo_postal', 20)->nullable();
            $table->text('observaciones')->nullable();
            $table->unsignedInteger('id_lista_precio')->nullable();
            $table->string('condicion_iva', 40)->default('Consumidor Final');
            $table->string('condicion_comercial', 40)->default('Contado');
            $table->decimal('limite_credito', 14, 2)->default(0);
            $table->boolean('activo')->default(true);
            $table->boolean('es_sistema')->default(false);
            $table->dateTime('creado_en')->useCurrent();
        });
    }

    private function auditarDuplicados(): void
    {
        $columna = $this->columnaDocumentoDisponible();
        $vistos = [];
        $duplicados = [];

        if ($columna !== null) {
            $filas = DB::table('clientes')->select(['id', $columna])->orderBy('id')->get();

            foreach ($filas as $fila) {
                $normalizado = preg_replace('/\D+/', '', (string) $fila->{$columna}) ?? '';

                if ($normalizado !== '' && isset($vistos[$normalizado])) {
                    $duplicados[$normalizado] = array_values(array_unique([
                        ...($duplicados[$normalizado] ?? [$vistos[$normalizado]]),
                        (int) $fila->id,
                    ]));
                } elseif ($normalizado !== '') {
                    $vistos[$normalizado] = (int) $fila->id;
                }
            }
        }

        if ($duplicados !== []) {
            throw new RuntimeException(
                'Migración detenida: hay documentos de clientes duplicados tras normalizar. '.
                json_encode($duplicados, JSON_UNESCAPED_UNICODE)
            );
        }
    }

    private function agregarColumnas(): void
    {
        $columnas = [
            'apellido' => static fn (Blueprint $table) => $table->string('apellido', 120)->default(''),
            'razon_social' => static fn (Blueprint $table) => $table->string('razon_social', 180)->nullable(),
            'numero_documento' => static fn (Blueprint $table) => $table->string('numero_documento', 30)->nullable(),
            'numero_documento_normalizado' => static fn (Blueprint $table) => $table->string('numero_documento_normalizado', 20)->nullable(),
            'celular' => static fn (Blueprint $table) => $table->string('celular', 50)->nullable(),
            'ciudad' => static fn (Blueprint $table) => $table->string('ciudad', 100)->nullable(),
            'provincia' => static fn (Blueprint $table) => $table->string('provincia', 100)->nullable(),
            'codigo_postal' => static fn (Blueprint $table) => $table->string('codigo_postal', 20)->nullable(),
            'observaciones' => static fn (Blueprint $table) => $table->text('observaciones')->nullable(),
            'condicion_comercial' => static fn (Blueprint $table) => $table->string('condicion_comercial', 40)->default('Contado'),
            'limite_credito' => static fn (Blueprint $table) => $table->decimal('limite_credito', 14, 2)->default(0),
            'activo' => static fn (Blueprint $table) => $table->boolean('activo')->default(true),
            'es_sistema' => static fn (Blueprint $table) => $table->boolean('es_sistema')->default(false),
        ];

        foreach ($columnas as $nombre => $definicion) {
            if (! Schema::hasColumn('clientes', $nombre)) {
                Schema::table('clientes', function (Blueprint $table) use ($definicion): void {
                    $definicion($table);
                });
            }
        }
    }

    private function migrarDocumentos(): void
    {
        $columnaOrigen = Schema::hasColumn('clientes', 'dni') ? 'dni' : 'numero_documento';
        $filas = DB::table('clientes')->select(['id', $columnaOrigen, 'numero_documento'])->orderBy('id')->get();

        foreach ($filas as $fila) {
            $numero = trim((string) ($fila->numero_documento ?? $fila->{$columnaOrigen} ?? ''));
            $normalizado = preg_replace('/\D+/', '', $numero) ?? '';
            DB::table('clientes')->where('id', (int) $fila->id)->update([
                'numero_documento' => $numero !== '' ? $numero : null,
                'numero_documento_normalizado' => $normalizado !== '' ? $normalizado : null,
            ]);
        }
    }

    private function eliminarDocumentoLegado(): void
    {
        if (Schema::hasColumn('clientes', 'dni')) {
            if ($this->indiceExiste('uq_cliente_dni')) {
                Schema::table('clientes', function (Blueprint $table): void {
                    $table->dropUnique('uq_cliente_dni');
                });
            }

            Schema::table('clientes', function (Blueprint $table): void {
                $table->dropColumn('dni');
            });
        }
    }

    private function asegurarIndiceDocumento(): void
    {
        if (! $this->indiceExiste(self::INDICE_DOCUMENTO)) {
            Schema::table('clientes', function (Blueprint $table): void {
                $table->unique('numero_documento_normalizado', self::INDICE_DOCUMENTO);
            });
        }
    }

    private function asegurarConsumidorFinal(): void
    {
        $consumidor = DB::table('clientes')->where('es_sistema', 1)->first();

        if ($consumidor === null) {
            $candidato = DB::table('clientes')->where('id', 1)->whereRaw('LOWER(nombre) = ?', ['consumidor final'])->first();

            if ($candidato !== null) {
                DB::table('clientes')->where('id', 1)->update(['es_sistema' => 1, 'activo' => 1]);
            } else {
                DB::table('clientes')->insert([
                    'nombre' => 'Consumidor Final',
                    'apellido' => '',
                    'tipo_documento' => 'DNI',
                    'condicion_iva' => 'Consumidor Final',
                    'condicion_comercial' => 'Contado',
                    'activo' => 1,
                    'es_sistema' => 1,
                    'creado_en' => now(),
                ]);
            }
        }
    }

    private function eliminarColumnasComerciales(): void
    {
        $columnas = [
            'apellido',
            'razon_social',
            'numero_documento',
            'numero_documento_normalizado',
            'celular',
            'ciudad',
            'provincia',
            'codigo_postal',
            'observaciones',
            'condicion_comercial',
            'limite_credito',
            'activo',
            'es_sistema',
        ];
        $existentes = array_values(array_filter(
            $columnas,
            static fn (string $columna): bool => Schema::hasColumn('clientes', $columna)
        ));

        if ($existentes !== []) {
            Schema::table('clientes', function (Blueprint $table) use ($existentes): void {
                $table->dropColumn($existentes);
            });
        }
    }

    private function columnaDocumentoDisponible(): ?string
    {
        $columna = null;

        if (Schema::hasColumn('clientes', 'numero_documento_normalizado')) {
            $columna = 'numero_documento_normalizado';
        } elseif (Schema::hasColumn('clientes', 'numero_documento')) {
            $columna = 'numero_documento';
        } elseif (Schema::hasColumn('clientes', 'dni')) {
            $columna = 'dni';
        }

        return $columna;
    }

    private function indiceExiste(string $indice): bool
    {
        $existe = Schema::hasIndex('clientes', $indice);

        return $existe;
    }
};
