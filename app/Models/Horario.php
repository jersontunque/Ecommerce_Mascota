<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Horario extends Model
{
    protected $fillable = ['dia_semana', 'hora_inicio', 'hora_fin', 'capacidad', 'activo'];

    protected $casts = [
        'dia_semana' => 'integer',
        'capacidad' => 'integer',
        'activo' => 'boolean',
    ];

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}