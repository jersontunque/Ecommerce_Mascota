<?php

namespace App\Http\Controllers;

use App\Models\MetodoPago;
use App\Models\Pedido;
use App\Models\Producto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PedidoController extends Controller
{
    // GET /api/metodos-pago
    public function metodosPago()
    {
        return MetodoPago::where('activo', true)
            ->orderBy('id')
            ->get(['id', 'nombre', 'slug', 'instrucciones']);
    }

    // GET /api/pedidos  -> pedidos del usuario con sesión
    public function index(Request $request)
    {
        return Pedido::where('user_id', $request->user()->id)
            ->with(['items', 'metodoPago:id,nombre,instrucciones'])
            ->orderByDesc('id')
            ->get();
    }

    // POST /api/pedidos
    public function store(Request $request)
    {
        $data = $request->validate([
            'metodo_pago_id'        => 'required|exists:metodos_pago,id',
            'direccion'             => 'required|string|max:255',
            'telefono'              => 'required|string|max:20',
            'notas'                 => 'nullable|string|max:500',
            'items'                 => 'required|array|min:1',
            'items.*.producto_id'   => 'required|integer|distinct|exists:productos,id',
            'items.*.cantidad'      => 'required|integer|min:1|max:20',
        ]);

        MetodoPago::where('activo', true)->findOrFail($data['metodo_pago_id']);

        $pedido = DB::transaction(function () use ($request, $data) {
            $cantidades = collect($data['items'])->pluck('cantidad', 'producto_id');

            // Bloquea los productos mientras se revisa el stock
            $productos = Producto::activos()
                ->whereIn('id', $cantidades->keys())
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = 0;
            $lineas = [];

            foreach ($cantidades as $id => $cantidad) {
                $producto = $productos->get($id);

                if (! $producto) {
                    throw ValidationException::withMessages([
                        'items' => ['Uno de los productos ya no está disponible.'],
                    ]);
                }

                if ($producto->stock < $cantidad) {
                    throw ValidationException::withMessages([
                        'items' => ["No hay stock suficiente de \"{$producto->nombre}\" (quedan {$producto->stock})."],
                    ]);
                }

                // El precio lo decide el servidor, nunca el navegador
                $precio = (float) ($producto->precio_oferta ?? $producto->precio);
                $subtotal = round($precio * $cantidad, 2);
                $total += $subtotal;

                $lineas[] = [
                    'producto'        => $producto,
                    'nombre'          => $producto->nombre,
                    'precio_unitario' => $precio,
                    'cantidad'        => $cantidad,
                    'subtotal'        => $subtotal,
                ];
            }

            $pedido = Pedido::create([
                'user_id'        => $request->user()->id,
                'metodo_pago_id' => $data['metodo_pago_id'],
                'estado'         => 'pendiente',
                'total'          => $total,
                'direccion'      => $data['direccion'],
                'telefono'       => $data['telefono'],
                'notas'          => $data['notas'] ?? null,
            ]);

            foreach ($lineas as $l) {
                $pedido->items()->create([
                    'producto_id'     => $l['producto']->id,
                    'nombre'          => $l['nombre'],
                    'precio_unitario' => $l['precio_unitario'],
                    'cantidad'        => $l['cantidad'],
                    'subtotal'        => $l['subtotal'],
                ]);

                $l['producto']->decrement('stock', $l['cantidad']);
                $l['producto']->increment('ventas', $l['cantidad']);
            }

            return $pedido;
        });

        return response()->json($pedido->load(['items', 'metodoPago:id,nombre,instrucciones']), 201);
    }
}