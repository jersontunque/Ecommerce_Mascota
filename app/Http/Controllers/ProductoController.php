<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    // GET /api/productos?categoria=perros&buscar=collar&page=1
    public function index(Request $request)
    {
        $productos = Producto::activos()
            ->with('categoria:id,nombre,slug')
            ->when($request->query('categoria'), fn ($q, $slug) =>
                $q->whereHas('categoria', fn ($c) => $c->where('slug', $slug))
            )
            ->when($request->query('buscar'), fn ($q, $texto) =>
                $q->where('nombre', 'like', "%{$texto}%")
            )
            ->latest()
            ->paginate(12);

        return response()->json($productos);
    }

    // GET /api/productos/mas-vendidos  (para el banner)
    public function masVendidos()
    {
        $productos = Producto::activos()
            ->with('categoria:id,nombre,slug')
            ->masVendidos()
            ->take(5)
            ->get();

        return response()->json($productos);
    }

    // GET /api/productos/{slug}
    public function show(Producto $producto)
    {
        abort_unless($producto->activo, 404);

        return response()->json($producto->load('categoria:id,nombre,slug'));
    }
}