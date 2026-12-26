<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Servicio extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'nombre', 'slug', 'descripcion', 'precio',
        'duracion_minutos', 'imagen', 'activo', 'destacado',
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'duracion_minutos' => 'integer',
        'activo' => 'boolean',
        'destacado' => 'boolean',
    ];

    protected $appends = ['imagen_url'];

    public function citas(): HasMany
    {
        return $this->hasMany(Cita::class);
    }

    public function getImagenUrlAttribute(): ?string
    {
        return $this->imagen ? Storage::disk('public')->url($this->imagen) : null;
    }

    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    public function scopeDestacados(Builder $query): Builder
    {
        return $query->where('destacado', true);
    }
}