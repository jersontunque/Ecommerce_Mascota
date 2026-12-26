<?php

use App\Http\Controllers\AdminCitaController;
use App\Http\Controllers\AdminHorarioController;
use App\Http\Controllers\AdminProductoController;
use App\Http\Controllers\AdminServicioController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CitaController;
use App\Http\Controllers\ProductoController;
use App\Http\Controllers\ServicioController;
use App\Models\Categoria;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PedidoController;
use Illuminate\Support\Facades\Log;
// ---------- Autenticación ----------
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);

// ---------- Tienda (lectura pública) ----------
Route::get('/categorias', fn () => Categoria::orderBy('nombre')->get(['id', 'nombre', 'slug']));
Route::get('/productos', [ProductoController::class, 'index']);
Route::get('/productos/mas-vendidos', [ProductoController::class, 'masVendidos']); // antes de {producto}
Route::get('/productos/{producto:slug}', [ProductoController::class, 'show']);

// ---------- Servicios (lectura pública) ----------
Route::get('/servicios', [ServicioController::class, 'index']);

// ---------- Usuario con sesión ----------
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', fn (Request $request) => $request->user());
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/metodos-pago', [PedidoController::class, 'metodosPago']);
Route::get('/pedidos', [PedidoController::class, 'index']);
Route::post('/pedidos', [PedidoController::class, 'store']);

    // Citas
    Route::get('/citas/disponibilidad', [CitaController::class, 'disponibilidad']);
    Route::get('/citas', [CitaController::class, 'index']);
    Route::post('/citas', [CitaController::class, 'store']);
    Route::patch('/citas/{cita}/cancelar', [CitaController::class, 'cancelar']);
});

// ---------- Panel de administración ----------
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::apiResource('productos', AdminProductoController::class);
    Route::apiResource('servicios', AdminServicioController::class);
    Route::apiResource('horarios', AdminHorarioController::class)->except(['show']);
 
    Route::get('citas', [AdminCitaController::class, 'index']);
    Route::patch('citas/{cita}/estado', [AdminCitaController::class, 'cambiarEstado']);
});

Route::get('/prueba-error', function () {
    Log::error('Error de prueba para Grafana');
    return response()->json(['ok' => true]);
});