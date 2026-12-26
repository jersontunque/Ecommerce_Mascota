<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pedido extends Model
{
    protected $fillable = [
        'user_id', 'metodo_pago_id', 'estado', 'total', 'direccion', 'telefono', 'notas',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function metodoPago()
    {
        return $this->belongsTo(MetodoPago::class, 'metodo_pago_id');
    }

    public function items()
    {
        return $this->hasMany(PedidoItem::class);
    }
}