<?php

namespace Database\Seeders;

use App\Models\MetodoPago;
use Illuminate\Database\Seeder;

class MetodoPagoSeeder extends Seeder
{
    public function run(): void
    {
        $metodos = [
            ['nombre' => 'Yape', 'slug' => 'yape',
             'instrucciones' => 'Yapea el total al 999 999 999 (Tienda Mascotas) y envía la captura por WhatsApp.'],
            ['nombre' => 'Plin', 'slug' => 'plin',
             'instrucciones' => 'Haz el Plin al 999 999 999 y envía la captura por WhatsApp.'],
            ['nombre' => 'Transferencia bancaria', 'slug' => 'transferencia',
             'instrucciones' => 'Transfiere a la cuenta BCP 000-0000000-0-00 (CCI 000-000-000000000000-00).'],
            ['nombre' => 'Pago contra entrega', 'slug' => 'contra-entrega',
             'instrucciones' => 'Pagas en efectivo cuando recibas tu pedido.'],
        ];

        foreach ($metodos as $m) {
            MetodoPago::updateOrCreate(['slug' => $m['slug']], $m + ['activo' => true]);
        }
    }
}