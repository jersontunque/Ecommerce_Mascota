<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use Illuminate\Http\Request;

class AdminCitaController extends Controller
{
    // GET /api/admin/citas?estado=pendiente&fecha=2026-10-30&page=1
    public function index(Request $request)
    {
        $query = Cita::with(['user:id,name,email', 'servicio:id,nombre,duracion_minutos'])
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio');

        if ($request->filled('estado')) {
            $query->where('estado', $request->estado);
        }

        if ($request->filled('fecha')) {
            $query->where('fecha', $request->fecha);
        }

        return $query->paginate(15);
    }

    // PATCH /api/admin/citas/{id}/estado
    public function cambiarEstado(Request $request, int $id)
    {
        $data = $request->validate([
            'estado' => 'required|in:pendiente,confirmada,completada,cancelada',
        ]);

        $cita = Cita::findOrFail($id);
        $cita->update($data);

        return ['id' => $cita->id, 'estado' => $cita->estado];
    }
}