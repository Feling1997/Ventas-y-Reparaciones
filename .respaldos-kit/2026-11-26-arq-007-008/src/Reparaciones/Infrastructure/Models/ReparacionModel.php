<?php

declare(strict_types=1);

namespace Ventas\Reparaciones\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Ventas\Core\Contactos\Infrastructure\Models\ContactoModel;

final class ReparacionModel extends Model
{
    protected $connection = 'sistema_reparaciones';

    protected $table = 'reparaciones';

    /** @var array<int, string> */
    protected $fillable = [
        'codigo',
        'contacto_id',
        'equipo_id',
        'estado_id',
        'prioridad',
        'problema',
        'cliente_nombre',
        'cliente_telefono',
        'pin_telefono',
        'diagnostico',
        'garantia',
        'precio',
        'entrega_parcial',
        'observaciones',
        'fecha_ingreso',
        'fecha_entrega',
        'activo',
    ];

    /** @var array<string, string> */
    protected $casts = [
        'precio' => 'decimal:2',
        'entrega_parcial' => 'decimal:2',
        'pin_telefono' => 'encrypted',
        'activo' => 'boolean',
        'fecha_ingreso' => 'datetime',
        'fecha_entrega' => 'datetime',
    ];

    public function contacto(): BelongsTo
    {
        $relacion = $this->belongsTo(ContactoModel::class, 'contacto_id');

        return $relacion;
    }

    public function equipo(): BelongsTo
    {
        $relacion = $this->belongsTo(EquipoReparacionModel::class, 'equipo_id');

        return $relacion;
    }

    public function estadoRelacion(): BelongsTo
    {
        $relacion = $this->belongsTo(EstadoReparacionModel::class, 'estado_id');

        return $relacion;
    }

    public function ticket(): HasOne
    {
        $relacion = $this->hasOne(TicketReparacionModel::class, 'reparacion_id');

        return $relacion;
    }

    public function adjuntos(): HasMany
    {
        $relacion = $this->hasMany(AdjuntoReparacionModel::class, 'reparacion_id');

        return $relacion;
    }
}
