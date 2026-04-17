<?php

use App\Http\Controllers\ClientController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes — Orders Service
|--------------------------------------------------------------------------
| Todas las rutas requieren token JWT válido (generado por el Auth Service)
| El middleware 'jwt.auth' valida el token en cada request.
|
| Base URL: http://localhost:8000/api/
|--------------------------------------------------------------------------
*/

// ── Ruta de salud (sin autenticación — para health checks de Docker) ──
Route::get('/health', fn() => response()->json([
    'service' => 'orders-service',
    'status'  => 'ok',
    'time'    => now()->toISOString(),
]));

// ── Rutas protegidas con JWT ───────────────────────────────────────────
Route::middleware('jwt.auth')->group(function () {

    // ── CLIENTES ──────────────────────────────────────────────────────
    // GET    /api/clients              → listar (con ?search= y ?is_active=)
    // POST   /api/clients              → crear
    // GET    /api/clients/{id}         → ver uno + sus pedidos recientes
    // PUT    /api/clients/{id}         → editar
    // DELETE /api/clients/{id}         → eliminar
    // PATCH  /api/clients/{id}/toggle  → activar/desactivar
    Route::apiResource('clients', ClientController::class);
    Route::patch('clients/{id}/toggle', [ClientController::class, 'toggle']);

    // ── PEDIDOS ───────────────────────────────────────────────────────
    // GET    /api/orders               → listar con filtros:
    //                                    ?status=pending|completed|cancelled
    //                                    ?client_id=1
    //                                    ?date_from=2024-01-01
    //                                    ?date_to=2024-12-31
    //                                    ?search=texto
    // POST   /api/orders               → crear
    // GET    /api/orders/{id}          → ver uno
    // PUT    /api/orders/{id}          → editar
    // DELETE /api/orders/{id}          → eliminar
    // PATCH  /api/orders/{id}/status   → cambiar estado { "status": "completed" }
    Route::apiResource('orders', OrderController::class);
    Route::patch('orders/{id}/status', [OrderController::class, 'changeStatus']);

    // ── DASHBOARD ─────────────────────────────────────────────────────
    // GET /api/dashboard/stats         → totales generales
    // GET /api/dashboard/chart?period=daily|monthly → datos para gráficas
    Route::prefix('dashboard')->group(function () {
        Route::get('stats', [DashboardController::class, 'stats']);
        Route::get('chart', [DashboardController::class, 'chart']);
    });
});
