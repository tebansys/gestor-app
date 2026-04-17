<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

/**
 * OrderController — CRUD de pedidos con filtros y cambio de estado.
 */
class OrderController extends Controller
{
    // ── GET /api/orders ───────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/orders",
     *     tags={"Pedidos"},
     *     summary="Listar pedidos con filtros y paginación",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",    in="query", description="pending | completed | cancelled", @OA\Schema(type="string", enum={"pending","completed","cancelled"})),
     *     @OA\Parameter(name="client_id", in="query", description="ID del cliente",                 @OA\Schema(type="integer")),
     *     @OA\Parameter(name="date_from", in="query", description="Fecha inicio (YYYY-MM-DD)",      @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="date_to",   in="query", description="Fecha fin (YYYY-MM-DD)",         @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="search",    in="query", description="Buscar en título o descripción", @OA\Schema(type="string")),
     *     @OA\Parameter(name="per_page",  in="query", description="Resultados por página",          @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page",      in="query", description="Número de página",               @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Lista paginada de pedidos",
     *         @OA\JsonContent(ref="#/components/schemas/PaginatedOrders")),
     *     @OA\Response(response=422, description="Estado inválido",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Order::with('client:id,name,email');

        if ($status = $request->input('status')) {
            if (!in_array($status, Order::STATUSES)) {
                return response()->json(['message' => 'Estado inválido. Use: pending, completed, cancelled'], 422);
            }
            $query->byStatus($status);
        }

        if ($clientId = $request->input('client_id')) {
            $query->byClient((int) $clientId);
        }

        if ($dateFrom = $request->input('date_from')) {
            $query->fromDate($dateFrom);
        }
        if ($dateTo = $request->input('date_to')) {
            $query->toDate($dateTo);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('title',       'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $orders = $query
            ->orderBy('created_at', 'desc')
            ->paginate($request->input('per_page', 10));

        return response()->json($orders);
    }

    // ── POST /api/orders ──────────────────────────────────────────────

    /**
     * @OA\Post(
     *     path="/orders",
     *     tags={"Pedidos"},
     *     summary="Crear un nuevo pedido (inicia en estado pending)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"client_id","title","total"},
     *             @OA\Property(property="client_id",   type="integer", example=1),
     *             @OA\Property(property="title",       type="string",  example="Pedido de materiales"),
     *             @OA\Property(property="description", type="string",  example="100 unidades de producto X"),
     *             @OA\Property(property="total",       type="number",  format="float", example=1500.00),
     *             @OA\Property(property="order_date",  type="string",  format="date",  example="2026-04-17")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Pedido creado",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Pedido creado exitosamente."),
     *             @OA\Property(property="data",    ref="#/components/schemas/Order")
     *         )),
     *     @OA\Response(response=422, description="Validación fallida",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_id'   => 'required|integer|exists:clients,id',
            'title'       => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'total'       => 'required|numeric|min:0',
            'order_date'  => 'nullable|date',
        ]);

        $validated['status']     = Order::STATUS_PENDING;
        $validated['order_date'] = $validated['order_date'] ?? now();

        $order = Order::create($validated);
        $order->load('client:id,name,email');

        return response()->json([
            'message' => 'Pedido creado exitosamente.',
            'data'    => $order,
        ], 201);
    }

    // ── GET /api/orders/{id} ──────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/orders/{id}",
     *     tags={"Pedidos"},
     *     summary="Ver un pedido por ID",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Datos del pedido",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", ref="#/components/schemas/Order")
     *         )),
     *     @OA\Response(response=404, description="Pedido no encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function show(int $id): JsonResponse
    {
        $order = Order::with('client')->findOrFail($id);

        return response()->json(['data' => $order]);
    }

    // ── PUT /api/orders/{id} ──────────────────────────────────────────

    /**
     * @OA\Put(
     *     path="/orders/{id}",
     *     tags={"Pedidos"},
     *     summary="Actualizar un pedido (no se puede editar si está cancelado)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="client_id",   type="integer", example=1),
     *             @OA\Property(property="title",       type="string",  example="Pedido actualizado"),
     *             @OA\Property(property="description", type="string",  example="Nueva descripción"),
     *             @OA\Property(property="total",       type="number",  format="float", example=2000.00),
     *             @OA\Property(property="order_date",  type="string",  format="date",  example="2026-04-20")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Pedido actualizado",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Pedido actualizado."),
     *             @OA\Property(property="data",    ref="#/components/schemas/Order")
     *         )),
     *     @OA\Response(response=422, description="No se puede editar un pedido cancelado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=404, description="Pedido no encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        if ($order->status === Order::STATUS_CANCELLED) {
            return response()->json(['message' => 'No se puede editar un pedido cancelado.'], 422);
        }

        $validated = $request->validate([
            'client_id'   => 'sometimes|integer|exists:clients,id',
            'title'       => 'sometimes|required|string|max:150',
            'description' => 'nullable|string|max:500',
            'total'       => 'sometimes|numeric|min:0',
            'order_date'  => 'nullable|date',
        ]);

        $order->update($validated);

        return response()->json([
            'message' => 'Pedido actualizado.',
            'data'    => $order->fresh()->load('client:id,name,email'),
        ]);
    }

    // ── DELETE /api/orders/{id} ───────────────────────────────────────

    /**
     * @OA\Delete(
     *     path="/orders/{id}",
     *     tags={"Pedidos"},
     *     summary="Eliminar un pedido",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Pedido eliminado",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Pedido eliminado.")
     *         )),
     *     @OA\Response(response=404, description="Pedido no encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $order = Order::findOrFail($id);
        $order->delete();

        return response()->json(['message' => 'Pedido eliminado.']);
    }

    // ── PATCH /api/orders/{id}/status ─────────────────────────────────

    /**
     * @OA\Patch(
     *     path="/orders/{id}/status",
     *     tags={"Pedidos"},
     *     summary="Cambiar estado de un pedido",
     *     description="Regla: un pedido completado no puede volver a pending.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"status"},
     *             @OA\Property(property="status", type="string", enum={"pending","completed","cancelled"}, example="completed")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Estado actualizado",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Estado actualizado a 'completed'."),
     *             @OA\Property(property="data",    ref="#/components/schemas/Order")
     *         )),
     *     @OA\Response(response=422, description="Transición de estado inválida",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=404, description="Pedido no encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function changeStatus(Request $request, int $id): JsonResponse
    {
        $order = Order::findOrFail($id);

        $validated = $request->validate([
            'status' => 'required|in:pending,completed,cancelled',
        ]);

        if ($order->status === Order::STATUS_COMPLETED && $validated['status'] === Order::STATUS_PENDING) {
            return response()->json([
                'message' => 'Un pedido completado no puede volver a estado pendiente.',
            ], 422);
        }

        $order->status     = $validated['status'];
        $order->updated_at = now();
        $order->save();

        return response()->json([
            'message' => "Estado actualizado a '{$order->status}'.",
            'data'    => $order,
        ]);
    }
}
