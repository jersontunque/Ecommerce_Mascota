<?php

namespace Database\Seeders;

use App\Models\Horario;
use App\Models\Servicio;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ServicioSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Servicios ----------
        // nombre, descripción, precio, duración (minutos), destacado
        $servicios = [
            ['Baño para perro pequeño', 'Baño con shampoo hipoalergénico, secado y cepillado. Para perros de hasta 10 kg.', 40.00, 60, true],
            ['Baño para perro grande', 'Baño completo con secado y cepillado. Para perros de más de 10 kg.', 70.00, 90, true],
            ['Corte de pelo y estilizado', 'Corte según la raza o el estilo que prefieras, con baño incluido.', 80.00, 90, true],
            ['Corte de uñas', 'Corte y limado de uñas, rápido y sin estrés.', 15.00, 15, false],
            ['Limpieza dental', 'Limpieza dental superficial para mantener un aliento fresco.', 50.00, 30, false],
            ['Baño y corte para gato', 'Baño suave y corte de pelo para gatos.', 60.00, 60, false],
        ];

        foreach ($servicios as [$nombre, $descripcion, $precio, $duracion, $destacado]) {
            Servicio::updateOrCreate(
                ['slug' => Str::slug($nombre)],
                [
                    'nombre' => $nombre,
                    'descripcion' => $descripcion,
                    'precio' => $precio,
                    'duracion_minutos' => $duracion,
                    'activo' => true,
                    'destacado' => $destacado,
                ]
            );
        }

        // ---------- Horario de atención ----------
        // Solo se crea si la tabla está vacía, para no duplicar al correr el seeder otra vez
        if (Horario::count() === 0) {
            // 1 = lunes ... 6 = sábado. El domingo no se atiende (no hay filas para el 7).
            foreach (range(1, 6) as $dia) {
                // Mañana y tarde, con descanso de 13:00 a 14:00. Se pueden atender 2 citas a la vez.
                Horario::create(['dia_semana' => $dia, 'hora_inicio' => '09:00', 'hora_fin' => '13:00', 'capacidad' => 2]);
                Horario::create(['dia_semana' => $dia, 'hora_inicio' => '14:00', 'hora_fin' => '18:00', 'capacidad' => 2]);
            }
        }
    }
}