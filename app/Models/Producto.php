<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Producto extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'categoria_id', 'nombre', 'slug', 'descripcion', 'marca', 'sku',
        'precio', 'precio_oferta', 'stock', 'imagen',
        'activo', 'destacado',
        // 'ventas' NO va aquí: solo lo modifica el sistema al vender
    ];

    protected $casts = [
        'precio' => 'decimal:2',
        'precio_oferta' => 'decimal:2',
        'activo' => 'boolean',
        'destacado' => 'boolean',
    ];

    // Se agrega automáticamente al JSON que recibe Angular
    protected $appends = ['imagen_url'];

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    // URL completa de la imagen guardada en storage/app/public
    public function getImagenUrlAttribute(): ?string
    {
        return $this->imagen ? Storage::disk('public')->url($this->imagen) : null;
    }

    // Productos visibles en la tienda
    public function scopeActivos(Builder $query): Builder
    {
        return $query->where('activo', true);
    }

    // Ordenados del más vendido al menos vendido (para el banner)
    public function scopeMasVendidos(Builder $query): Builder
    {
        return $query->orderByDesc('ventas');
    }
}