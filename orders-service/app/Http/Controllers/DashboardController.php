<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

/**
 * DashboardController — estadísticas para el dashboard de Angular.
 */
class DashboardController extends Controller
{
    // ── GET /api/dashboard/stats ─────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/dashboard/stats",
     *     tags={"Dashboard"},
     *     summary="Estadísticas generales del sistema",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="Resumen de pedidos, clientes e ingresos",
     *         @OA\JsonContent(
     *             @OA\Property(property="orders", type="object",
     *                 @OA\Property(property="total",      type="integer", example=120),
     *                 @OA\Property(property="completed",  type="integer", example=80),
     *                 @OA\Property(property="pending",    type="integer", example=30),
     *                 @OA\Property(property="cancelled",  type="integer", example=10),
     *                 @OA\Property(property="this_month", type="integer", example=15)
     *             ),
     *             @OA\Property(property="clients", type="object",
     *                 @OA\Property(property="total",  type="integer", example=45),
     *                 @OA\Property(property="active", type="integer", example=40)
     *             ),
     *             @OA\Property(property="revenue", type="object",
     *                 @OA\Property(property="total_completed", type="number", format="float", example=98500.00)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function stats(): JsonResponse
    {
        $totalOrders     = Order::count();
        $completedOrders = Order::where('status', 'completed')->count();
        $pendingOrders   = Order::where('status', 'pending')->count();
        $cancelledOrders = Order::where('status', 'cancelled')->count();
        $activeClients   = Client::where('is_active', true)->count();
        $totalClients    = Client::count();
        $totalRevenue    = Order::where('status', 'completed')->sum('total');
        $ordersThisMonth = Order::whereMonth('order_date', now()->month)
            ->whereYear('order_date', now()->year)
            ->count();

        return response()->json([
            'orders' => [
                'total'      => $totalOrders,
                'completed'  => $completedOrders,
                'pending'    => $pendingOrders,
                'cancelled'  => $cancelledOrders,
                'this_month' => $ordersThisMonth,
            ],
            'clients' => [
                'total'  => $totalClients,
                'active' => $activeClients,
            ],
            'revenue' => [
                'total_completed' => round((float) $totalRevenue, 2),
            ],
        ]);
    }

    // ── GET /api/dashboard/chart ─────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/dashboard/chart",
     *     tags={"Dashboard"},
     *     summary="Datos de pedidos agrupados por día o mes para gráficas",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(
     *         name="period",
     *         in="query",
     *         description="Agrupación temporal: daily (últimos 30 días) o monthly (últimos 12 meses)",
     *         @OA\Schema(type="string", enum={"daily","monthly"}, default="daily")
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Serie de datos para Chart.js",
     *         @OA\JsonContent(
     *             @OA\Property(property="period", type="string", example="daily"),
     *             @OA\Property(property="data", type="array",
     *                 @OA\Items(
     *                     @OA\Property(property="label",     type="string",  example="2026-04-17"),
     *                     @OA\Property(property="total",     type="integer", example=5),
     *                     @OA\Property(property="completed", type="integer", example=3),
     *                     @OA\Property(property="pending",   type="integer", example=2)
     *                 )
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function chart(): JsonResponse
    {
        $period = request()->input('period', 'daily');

        if ($period === 'monthly') {
            $data = DB::select("
                SELECT
                    YEAR(order_date)  AS year,
                    MONTH(order_date) AS month,
                    COUNT(*)          AS total,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                    SUM(CASE WHEN status = 'pending'   THEN 1 ELSE 0 END) AS pending
                FROM orders
                WHERE order_date >= DATEADD(month, -12, GETDATE())
                GROUP BY YEAR(order_date), MONTH(order_date)
                ORDER BY year, month
            ");

            $chart = array_map(fn($row) => [
                'label'     => sprintf('%04d-%02d', $row->year, $row->month),
                'total'     => $row->total,
                'completed' => $row->completed,
                'pending'   => $row->pending,
            ], $data);
        } else {
            $data = DB::select("
                SELECT
                    CONVERT(varchar(10), order_date, 23) AS date,
                    COUNT(*)                              AS total,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed,
                    SUM(CASE WHEN status = 'pending'   THEN 1 ELSE 0 END) AS pending
                FROM orders
                WHERE order_date >= DATEADD(day, -30, GETDATE())
                GROUP BY CONVERT(varchar(10), order_date, 23)
                ORDER BY date
            ");

            $chart = array_map(fn($row) => [
                'label'     => $row->date,
                'total'     => $row->total,
                'completed' => $row->completed,
                'pending'   => $row->pending,
            ], $data);
        }

        return response()->json([
            'period' => $period,
            'data'   => $chart,
        ]);
    }
}
