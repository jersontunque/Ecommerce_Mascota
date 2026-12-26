<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AdminServicioController extends Controller
{
    private function reglas(): array
    {
        return [
            'nombre'           => 'required|string|max:120',
            'descripcion'      => 'nullable|string',
            'duracion_minutos' => 'required|integer|min:5|max:480',
            'precio'           => 'required|numeric|min:0',
            'destacado'        => 'boolean',
            'activo'           => 'boolean',
        ];
    }

    public function index()
    {
        return Servicio::orderBy('nombre')->get();
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->reglas());

        if (Schema::hasColumn('servicios', 'slug')) {
            $data['slug'] = Str::slug($data['nombre']) . '-' . Str::lower(Str::random(4));
        }

        return response()->json(Servicio::create($data), 201);
    }

    public function update(Request $request, int $id)
    {
        $servicio = Servicio::findOrFail($id);
        $servicio->update($request->validate($this->reglas()));

        return $servicio;
    }

    public function destroy(int $id)
    {
        Servicio::findOrFail($id)->delete();

        return response()->noContent();
    }
}