<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->id();

            // Relación con la categoría (ej: Perros, Gatos, Accesorios)
            $table->foreignId('categoria_id')->nullable()->constrained('categorias')->nullOnDelete();

            // Datos principales
            $table->string('nombre', 150);
            $table->string('slug', 170)->unique();      // para URLs amigables: /productos/croquetas-premium
            $table->text('descripcion')->nullable();
            $table->string('marca', 80)->nullable();
            $table->string('sku', 50)->nullable()->unique(); // código interno del producto

            // Precio y stock
            $table->decimal('precio', 10, 2);
            $table->decimal('precio_oferta', 10, 2)->nullable();
            $table->unsignedInteger('stock')->default(0);

            // Imagen (se guarda la ruta, no la imagen)
            $table->string('imagen')->nullable();

            // Popularidad: sube con cada unidad vendida
            $table->unsignedInteger('ventas')->default(0);

            // Visibilidad
            $table->boolean('activo')->default(true);      // si se muestra en la tienda
            $table->boolean('destacado')->default(false);  // para destacarlo manualmente

            $table->timestamps();
            $table->softDeletes(); // "borrar" sin perder el historial de pedidos

            // Índices para que las consultas del banner y los filtros sean rápidas
            $table->index('ventas');
            $table->index(['activo', 'categoria_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};