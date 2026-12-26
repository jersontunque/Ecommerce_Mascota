<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cita extends Model
{
    public const PENDIENTE = 'pendiente';
    public const CONFIRMADA = 'confirmada';
    public const COMPLETADA = 'completada';
    public const CANCELADA = 'cancelada';

    protected $fillable = [
        'user_id', 'servicio_id', 'nombre_mascota',
        'fecha', 'hora_inicio', 'hora_fin',
        'estado', 'precio', 'notas',
    ];

    protected $casts = [
        'fecha' => 'date:Y-m-d',
        'precio' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class);
    }

    public function scopeOcupanAgenda(Builder $query): Builder
    {
        return $query->whereIn('estado', [self::PENDIENTE, self::CONFIRMADA]);
    }
}