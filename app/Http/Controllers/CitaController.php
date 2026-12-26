<?php

namespace App\Http\Controllers;

use App\Models\Cita;
use App\Models\Horario;
use App\Models\Servicio;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CitaController extends Controller
{
    // Zona horaria de la tienda (para saber qué es "hoy" y qué horas ya pasaron)
    private const ZONA = 'America/Lima';

    // Las citas pueden empezar cada 30 minutos dentro del horario de atención
    private const PASO_MINUTOS = 30;

    // GET /api/citas  -> citas del usuario con sesión
    public function index(Request $request)
    {
        $citas = Cita::where('user_id', $request->user()->id)
            ->with('servicio:id,nombre,duracion_minutos')
            ->orderByDesc('fecha')
            ->orderByDesc('hora_inicio')
            ->get();

        return response()->json($citas);
    }

    // GET /api/citas/disponibilidad?servicio_id=1&fecha=2026-10-28
    public function disponibilidad(Request $request)
    {
        $hoy = now(self::ZONA)->toDateString();

        $data = $request->validate([
            'servicio_id' => 'required|exists:servicios,id',
            'fecha' => "required|date_format:Y-m-d|after_or_equal:{$hoy}",
        ]);

        $servicio = Servicio::activos()->findOrFail($data['servicio_id']);
        $duracion = $servicio->duracion_minutos;

        $ahora = now(self::ZONA);
        $esHoy = $data['fecha'] === $hoy;
        $minutosAhora = $ahora->hour * 60 + $ahora->minute;

        $citas = Cita::ocupanAgenda()
            ->where('fecha', $data['fecha'])
            ->get(['hora_inicio', 'hora_fin']);

        $espacios = [];

        foreach ($this->bloquesDelDia($data['fecha']) as $bloque) {
            $bloqueInicio = $this->aMinutos($bloque->hora_inicio);
            $bloqueFin = $this->aMinutos($bloque->hora_fin);

            for ($t = $bloqueInicio; $t + $duracion <= $bloqueFin; $t += self::PASO_MINUTOS) {
                // Hoy no se ofrecen horas que ya pasaron
                if ($esHoy && $t <= $minutosAhora) {
                    continue;
                }

                if ($this->hayCupo($citas, $t, $t + $duracion, $bloque->capacidad)) {
                    $espacios[] = [
                        'hora_inicio' => $this->aHora($t),
                        'hora_fin' => $this->aHora($t + $duracion),
                    ];
                }
            }
        }

        return response()->json($espacios);
    }

    // POST /api/citas
    public function store(Request $request)
    {
        $hoy = now(self::ZONA)->toDateString();

        $data = $request->validate([
            'servicio_id' => 'required|exists:servicios,id',
            'nombre_mascota' => 'required|string|max:80',
            'fecha' => "required|date_format:Y-m-d|after_or_equal:{$hoy}",
            'hora_inicio' => 'required|date_format:H:i',
            'notas' => 'nullable|string|max:500',
        ]);

        $servicio = Servicio::activos()->findOrFail($data['servicio_id']);

        $inicio = $this->aMinutos($data['hora_inicio']);
        $fin = $inicio + $servicio->duracion_minutos;

        // Si es hoy, la hora no puede haber pasado
        $ahora = now(self::ZONA);
        if ($data['fecha'] === $hoy && $inicio <= $ahora->hour * 60 + $ahora->minute) {
            throw ValidationException::withMessages([
                'hora_inicio' => ['Esa hora ya pasó. Elige otra.'],
            ]);
        }

        $cita = DB::transaction(function () use ($request, $data, $servicio, $inicio, $fin) {
            // El horario de atención debe cubrir toda la duración del servicio
            $bloque = $this->bloquesDelDia($data['fecha'])->first(
                fn ($b) => $this->aMinutos($b->hora_inicio) <= $inicio
                    && $this->aMinutos($b->hora_fin) >= $fin
            );

            if (! $bloque || ($inicio - $this->aMinutos($bloque->hora_inicio)) % self::PASO_MINUTOS !== 0) {
                throw ValidationException::withMessages([
                    'hora_inicio' => ['Esa hora no está dentro del horario de atención.'],
                ]);
            }

            // Bloquea el horario mientras se verifica el cupo, para que dos personas
            // no puedan reservar el último espacio al mismo tiempo
            Horario::whereKey($bloque->id)->lockForUpdate()->first();

            $citas = Cita::ocupanAgenda()
                ->where('fecha', $data['fecha'])
                ->get(['hora_inicio', 'hora_fin']);

            if (! $this->hayCupo($citas, $inicio, $fin, $bloque->capacidad)) {
                throw ValidationException::withMessages([
                    'hora_inicio' => ['Ese horario ya no está disponible. Elige otro.'],
                ]);
            }

            return Cita::create([
                'user_id' => $request->user()->id,
                'servicio_id' => $servicio->id,
                'nombre_mascota' => $data['nombre_mascota'],
                'fecha' => $data['fecha'],
                'hora_inicio' => $this->aHora($inicio),
                'hora_fin' => $this->aHora($fin),
                'estado' => Cita::PENDIENTE,
                'precio' => $servicio->precio, // se guarda el precio de hoy
                'notas' => $data['notas'] ?? null,
            ]);
        });

        return response()->json($cita->load('servicio:id,nombre,duracion_minutos'), 201);
    }

    // PATCH /api/citas/{cita}/cancelar
    public function cancelar(Request $request, Cita $cita)
    {
        // Solo el dueño de la cita puede cancelarla
        abort_unless($cita->user_id === $request->user()->id, 403);

        if (! in_array($cita->estado, [Cita::PENDIENTE, Cita::CONFIRMADA])) {
            throw ValidationException::withMessages([
                'estado' => ['Esta cita ya no se puede cancelar.'],
            ]);
        }

        $cita->update(['estado' => Cita::CANCELADA]);

        return response()->json($cita->load('servicio:id,nombre,duracion_minutos'));
    }

    // ---------- Ayudas internas ----------

    // Bloques de atención activos para el día de la semana de esa fecha (1 = lunes ... 7 = domingo)
    private function bloquesDelDia(string $fecha): Collection
    {
        $diaSemana = Carbon::createFromFormat('Y-m-d', $fecha, self::ZONA)->dayOfWeekIso;

        return Horario::activos()
            ->where('dia_semana', $diaSemana)
            ->orderBy('hora_inicio')
            ->get();
    }

    // ¿Se puede agregar una cita entre $inicio y $fin sin pasar la capacidad en ningún momento?
    private function hayCupo(Collection $citas, int $inicio, int $fin, int $capacidad): bool
    {
        // La ocupación solo cambia cuando empieza otra cita, así que basta revisar esos puntos
        $puntos = [$inicio];
        foreach ($citas as $cita) {
            $citaInicio = $this->aMinutos($cita->hora_inicio);
            if ($citaInicio > $inicio && $citaInicio < $fin) {
                $puntos[] = $citaInicio;
            }
        }

        foreach ($puntos as $punto) {
            $ocupadas = $citas->filter(
                fn ($c) => $this->aMinutos($c->hora_inicio) <= $punto
                    && $this->aMinutos($c->hora_fin) > $punto
            )->count();

            if ($ocupadas >= $capacidad) {
                return false;
            }
        }

        return true;
    }

    // "09:30" o "09:30:00" -> 570
    private function aMinutos(string $hora): int
    {
        [$h, $m] = explode(':', substr($hora, 0, 5));

        return (int) $h * 60 + (int) $m;
    }

    // 570 -> "09:30"
    private function aHora(int $minutos): string
    {
        return sprintf('%02d:%02d', intdiv($minutos, 60), $minutos % 60);
    }
}