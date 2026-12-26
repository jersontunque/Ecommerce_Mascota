<?php

namespace App\Http\Controllers;

use App\Models\Servicio;
use Illuminate\Http\Request;

class ServicioController extends Controller
{
    // GET /api/servicios            -> todos los servicios activos
    // GET /api/servicios?destacados=1 -> solo los destacados (para el dashboard)
    public function index(Request $request)
    {
        $servicios = Servicio::activos()
            ->when($request->boolean('destacados'), fn ($q) => $q->destacados())
            ->orderByDesc('destacado')
            ->orderBy('nombre')
            ->get();

        return response()->json($servicios);
    }
}