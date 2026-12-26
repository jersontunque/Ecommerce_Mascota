<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PedidoItem extends Model
{
    protected $fillable = [
        'pedido_id', 'producto_id', 'nombre', 'precio_unitario', 'cantidad', 'subtotal',
    ];
}