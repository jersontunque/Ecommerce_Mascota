<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AdminProductoController extends Controller
{
    // GET /api/admin/productos?buscar=...  (incluye los inactivos)
    public function index(Request $request)
    {
        $productos = Producto::with('categoria:id,nombre,slug')
            ->when($request->query('buscar'), fn ($q, $texto) =>
                $q->where('nombre', 'like', "%{$texto}%")
            )
            ->latest()
            ->paginate(15);

        return response()->json($productos);
    }

    // GET /api/admin/productos/{id}
    public function show(Producto $producto)
    {
        return response()->json($producto->load('categoria:id,nombre,slug'));
    }

    // POST /api/admin/productos
    public function store(Request $request)
    {
        $data = $request->validate($this->reglas());

        $data['slug'] = $this->generarSlug($data['nombre']);

        if ($request->hasFile('imagen')) {
            $data['imagen'] = $request->file('imagen')->store('productos', 'public');
        }

        $producto = Producto::create($data);

        return response()->json($producto->load('categoria:id,nombre,slug'), 201);
    }

    // POST /api/admin/productos/{id}  con el campo _method=PUT (necesario para subir imágenes)
    public function update(Request $request, Producto $producto)
    {
        $data = $request->validate($this->reglas($producto->id));

        if ($data['nombre'] !== $producto->nombre) {
            $data['slug'] = $this->generarSlug($data['nombre'], $producto->id);
        }

        if ($request->hasFile('imagen')) {
            // Borra la imagen anterior para no acumular archivos
            if ($producto->imagen) {
                Storage::disk('public')->delete($producto->imagen);
            }
            $data['imagen'] = $request->file('imagen')->store('productos', 'public');
        } else {
            unset($data['imagen']);
        }

        $producto->update($data);

        return response()->json($producto->fresh()->load('categoria:id,nombre,slug'));
    }

    // DELETE /api/admin/productos/{id}  (borrado suave)
    public function destroy(Producto $producto)
    {
        $producto->delete();

        return response()->json(['message' => 'Producto eliminado']);
    }

    private function reglas(?int $ignorarId = null): array
    {
        return [
            'categoria_id' => 'nullable|exists:categorias,id',
            'nombre' => 'required|string|max:150',
            'descripcion' => 'nullable|string',
            'marca' => 'nullable|string|max:80',
            'sku' => ['nullable', 'string', 'max:50', Rule::unique('productos', 'sku')->ignore($ignorarId)],
            'precio' => 'required|numeric|min:0',
            'precio_oferta' => 'nullable|numeric|min:0|lt:precio',
            'stock' => 'required|integer|min:0',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'activo' => 'boolean',
            'destacado' => 'boolean',
        ];
    }

    // Genera un slug único (incluye productos borrados, porque el índice único también los cuenta)
    private function generarSlug(string $nombre, ?int $ignorarId = null): string
    {
        $base = Str::slug($nombre);
        $slug = $base;
        $i = 2;

        while (
            Producto::withTrashed()
                ->where('slug', $slug)
                ->when($ignorarId, fn ($q) => $q->where('id', '!=', $ignorarId))
                ->exists()
        ) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}