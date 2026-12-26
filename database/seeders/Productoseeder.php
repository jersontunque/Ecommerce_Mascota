<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductoSeeder extends Seeder
{
    public function run(): void
    {
        // ---------- Categorías ----------
        $categorias = [
            'perros' => 'Perros',
            'gatos' => 'Gatos',
            'accesorios' => 'Accesorios',
            'higiene' => 'Higiene',
        ];

        $ids = [];
        foreach ($categorias as $slug => $nombre) {
            $ids[$slug] = Categoria::firstOrCreate(['slug' => $slug], ['nombre' => $nombre])->id;
        }

        // ---------- Productos ----------
        // cat, nombre, marca, precio, oferta, stock, ventas, destacado
        $productos = [
            ['perros', 'Croquetas Premium para Perro Adulto 15 kg', 'NutriPet', 189.90, 169.90, 25, 148, true],
            ['perros', 'Croquetas Cachorro Razas Pequeñas 3 kg', 'NutriPet', 59.90, null, 40, 96, false],
            ['perros', 'Snack Dental para Perro (pack x12)', 'DentaPaw', 24.50, null, 80, 210, true],
            ['gatos', 'Alimento Húmedo Gato Salmón (pack x12)', 'FelinoGold', 54.00, 49.00, 60, 175, true],
            ['gatos', 'Croquetas Gato Esterilizado 7 kg', 'FelinoGold', 119.00, null, 18, 87, false],
            ['gatos', 'Arena Sanitaria Aglomerante 10 kg', 'PuraArena', 39.90, null, 70, 132, false],
            ['accesorios', 'Rascador Torre para Gato 90 cm', 'CatClimb', 149.00, 129.00, 8, 41, false],
            ['accesorios', 'Collar Ajustable Rojo talla M', 'PawStyle', 19.90, null, 100, 64, false],
            ['accesorios', 'Correa Retráctil 5 m', 'PawStyle', 34.90, null, 35, 58, false],
            ['accesorios', 'Cama Ortopédica Mediana', 'DreamPet', 99.00, 85.00, 12, 33, false],
            ['higiene', 'Shampoo Hipoalergénico 500 ml', 'PetCare', 29.90, null, 45, 77, false],
            ['higiene', 'Cepillo Quitapelos', 'PetCare', 17.50, null, 55, 52, false],
            ['accesorios', 'Juguete Pelota con Sonido (pack x3)', 'PawStyle', 14.90, null, 0, 90, false], // agotado, para probar
        ];

        foreach ($productos as $i => [$cat, $nombre, $marca, $precio, $oferta, $stock, $ventas, $destacado]) {
            $producto = Producto::firstOrNew(['slug' => Str::slug($nombre)]);

            // forceFill porque "ventas" no está en $fillable a propósito
            $producto->forceFill([
                'categoria_id' => $ids[$cat],
                'nombre' => $nombre,
                'descripcion' => "{$nombre}. Producto de ejemplo para probar la tienda.",
                'marca' => $marca,
                'sku' => sprintf('PET-%03d', $i + 1),
                'precio' => $precio,
                'precio_oferta' => $oferta,
                'stock' => $stock,
                'ventas' => $ventas,
                'activo' => true,
                'destacado' => $destacado,
            ])->save();
        }
    }
}