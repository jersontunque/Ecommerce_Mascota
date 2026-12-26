<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Horario de atención semanal. Un día puede tener varios bloques
        // (por ejemplo 09:00-13:00 y 14:00-18:00, con descanso al mediodía).
        Schema::create('horarios', function (Blueprint $table) {
            $table->id();

            $table->unsignedTinyInteger('dia_semana'); // 1 = lunes ... 7 = domingo
            $table->time('hora_inicio');
            $table->time('hora_fin');

            // Cuántas citas pueden atenderse a la vez (ej: 2 peluqueros = capacidad 2)
            $table->unsignedTinyInteger('capacidad')->default(1);

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->index('dia_semana');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('horarios');
    }
};