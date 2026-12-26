<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('servicios', function (Blueprint $table) {
            $table->id();

            $table->string('nombre', 120);
            $table->string('slug', 140)->unique();
            $table->text('descripcion')->nullable();

            $table->decimal('precio', 10, 2);
            $table->unsignedSmallInteger('duracion_minutos')->default(60); // cuánto dura el servicio

            $table->string('imagen')->nullable(); // ruta del archivo, igual que en productos

            $table->boolean('activo')->default(true);      // si se ofrece actualmente
            $table->boolean('destacado')->default(false);  // para mostrarlo en el banner de arriba

            $table->timestamps();
            $table->softDeletes();

            $table->index(['activo', 'destacado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('servicios');
    }
};