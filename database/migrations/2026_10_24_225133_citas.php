<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('citas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('servicio_id')->constrained('servicios')->restrictOnDelete();

            $table->string('nombre_mascota', 80);

            // Cuándo es la cita
            $table->date('fecha');
            $table->time('hora_inicio');
            $table->time('hora_fin'); // hora_inicio + duración del servicio

            // pendiente | confirmada | completada | cancelada
            $table->string('estado', 20)->default('pendiente');

            // Precio del servicio al momento de reservar (por si luego cambia)
            $table->decimal('precio', 10, 2);

            $table->text('notas')->nullable();

            $table->timestamps();

            // Para consultar rápido "¿qué citas hay ese día a esa hora?"
            $table->index(['fecha', 'hora_inicio']);
            $table->index(['user_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('citas');
    }
};