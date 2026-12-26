<?php

namespace App\Http\Controllers;

use App\Models\Horario;
use Illuminate\Http\Request;

class AdminHorarioController extends Controller
{
    private function reglas(): array
    {
        return [
            'dia_semana'  => 'required|integer|between:1,7',
            'hora_inicio' => 'required|date_format:H:i',
            'hora_fin'    => 'required|date_format:H:i|after:hora_inicio',
            'capacidad'   => 'required|integer|min:1|max:50',
            'activo'      => 'boolean',
        ];
    }

    public function index()
    {
        return Horario::orderBy('dia_semana')->orderBy('hora_inicio')->get();
    }

    public function store(Request $request)
    {
        return response()->json(Horario::create($request->validate($this->reglas())), 201);
    }

    public function update(Request $request, int $id)
    {
        $horario = Horario::findOrFail($id);
        $horario->update($request->validate($this->reglas()));

        return $horario;
    }

    public function destroy(int $id)
    {
        Horario::findOrFail($id)->delete();

        return response()->noContent();
    }
}