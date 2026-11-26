<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

final class Moneda extends Model
{
    protected $table = 'monedas';

    protected $fillable = [
        'nombre',
        'codigo',
        'simbolo',
        'decimales',
        'separador_decimal',
        'separador_miles',
        'posicion_simbolo',
        'valor_conversion',
        'activa',
        'es_base',
    ];

    protected $casts = [
        'valor_conversion' => 'decimal:30',
        'decimales' => 'integer',
        'activa' => 'boolean',
        'es_base' => 'boolean',
    ];

    public function scopeActivas(Builder $consulta): Builder
    {
        $resultado = $consulta->where('activa', true);

        return $resultado;
    }

    public function scopeBase(Builder $consulta): Builder
    {
        $resultado = $consulta->where('es_base', true);

        return $resultado;
    }

    public function scopeOrdenadas(Builder $consulta): Builder
    {
        $resultado = $consulta->orderByDesc('es_base')->orderBy('nombre');

        return $resultado;
    }
}
