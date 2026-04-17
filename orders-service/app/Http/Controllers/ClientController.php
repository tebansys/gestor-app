<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;

/**
 * ClientController — CRUD completo de clientes.
 */
class ClientController extends Controller
{
    // ── GET /api/clients ──────────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/clients",
     *     tags={"Clientes"},
     *     summary="Listar clientes paginados",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="search",    in="query", description="Buscar por nombre o email", @OA\Schema(type="string")),
     *     @OA\Parameter(name="is_active", in="query", description="Filtrar por estado (true/false)", @OA\Schema(type="boolean")),
     *     @OA\Parameter(name="per_page",  in="query", description="Resultados por página (default 10)", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="page",      in="query", description="Número de página", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Lista paginada de clientes",
     *         @OA\JsonContent(ref="#/components/schemas/PaginatedClients")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $query = Client::query();

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name',  'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($request->has('is_active')) {
            $query->where('is_active', filter_var($request->input('is_active'), FILTER_VALIDATE_BOOLEAN));
        }

        $clients = $query
            ->orderBy('name')
            ->paginate($request->input('per_page', 10));

        return response()->json($clients);
    }

    // ── POST /api/clients ─────────────────────────────────────────────

    /**
     * @OA\Post(
     *     path="/clients",
     *     tags={"Clientes"},
     *     summary="Crear un nuevo cliente",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             required={"name","email"},
     *             @OA\Property(property="name",    type="string",  example="María López"),
     *             @OA\Property(property="email",   type="string",  example="maria@ejemplo.com"),
     *             @OA\Property(property="phone",   type="string",  example="0987654321"),
     *             @OA\Property(property="address", type="string",  example="Guayaquil, Ecuador")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Cliente creado",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Cliente creado exitosamente."),
     *             @OA\Property(property="data",    ref="#/components/schemas/Client")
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
            'name'    => 'required|string|max:100',
            'email'   => 'required|email|max:150|unique:clients,email',
            'phone'   => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
        ]);

        $client = Client::create($validated);

        return response()->json([
            'message' => 'Cliente creado exitosamente.',
            'data'    => $client,
        ], 201);
    }

    // ── GET /api/clients/{id} ─────────────────────────────────────────

    /**
     * @OA\Get(
     *     path="/clients/{id}",
     *     tags={"Clientes"},
     *     summary="Ver un cliente con sus últimos 10 pedidos",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Datos del cliente",
     *         @OA\JsonContent(
     *             @OA\Property(property="data", ref="#/components/schemas/Client")
     *         )),
     *     @OA\Response(response=404, description="Cliente no encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function show(int $id): JsonResponse
    {
        $client = Client::with([
            'orders' => fn($q) => $q->orderBy('order_date', 'desc')->limit(10),
        ])->findOrFail($id);

        return response()->json(['data' => $client]);
    }

    // ── PUT /api/clients/{id} ─────────────────────────────────────────

    /**
     * @OA\Put(
     *     path="/clients/{id}",
     *     tags={"Clientes"},
     *     summary="Actualizar un cliente",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(required=true,
     *         @OA\JsonContent(
     *             @OA\Property(property="name",      type="string",  example="Nombre actualizado"),
     *             @OA\Property(property="email",     type="string",  example="nuevo@email.com"),
     *             @OA\Property(property="phone",     type="string",  example="0991111111"),
     *             @OA\Property(property="address",   type="string",  example="Cuenca, Ecuador"),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Cliente actualizado",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Cliente actualizado."),
     *             @OA\Property(property="data",    ref="#/components/schemas/Client")
     *         )),
     *     @OA\Response(response=404, description="Cliente no encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $client = Client::findOrFail($id);

        $validated = $request->validate([
            'name'      => 'sometimes|required|string|max:100',
            'email'     => "sometimes|required|email|max:150|unique:clients,email,{$id}",
            'phone'     => 'nullable|string|max:20',
            'address'   => 'nullable|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $client->update($validated);
        $client->updated_at = now();
        $client->save();

        return response()->json([
            'message' => 'Cliente actualizado.',
            'data'    => $client->fresh(),
        ]);
    }

    // ── DELETE /api/clients/{id} ──────────────────────────────────────

    /**
     * @OA\Delete(
     *     path="/clients/{id}",
     *     tags={"Clientes"},
     *     summary="Eliminar un cliente (sin pedidos pendientes)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Cliente eliminado",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Cliente eliminado correctamente.")
     *         )),
     *     @OA\Response(response=422, description="Cliente tiene pedidos pendientes",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=404, description="Cliente no encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function destroy(int $id): JsonResponse
    {
        $client = Client::findOrFail($id);

        $activePendingOrders = $client->orders()->where('status', 'pending')->count();
        if ($activePendingOrders > 0) {
            return response()->json([
                'message' => "No se puede eliminar: el cliente tiene {$activePendingOrders} pedido(s) pendiente(s).",
            ], 422);
        }

        $client->delete();

        return response()->json(['message' => 'Cliente eliminado correctamente.']);
    }

    // ── PATCH /api/clients/{id}/toggle ───────────────────────────────

    /**
     * @OA\Patch(
     *     path="/clients/{id}/toggle",
     *     tags={"Clientes"},
     *     summary="Activar o desactivar un cliente",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Estado actualizado",
     *         @OA\JsonContent(
     *             @OA\Property(property="message",   type="string",  example="Cliente activado."),
     *             @OA\Property(property="is_active", type="boolean", example=true)
     *         )),
     *     @OA\Response(response=404, description="Cliente no encontrado",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage")),
     *     @OA\Response(response=401, description="Token inválido o ausente",
     *         @OA\JsonContent(ref="#/components/schemas/ErrorMessage"))
     * )
     */
    public function toggle(int $id): JsonResponse
    {
        $client            = Client::findOrFail($id);
        $client->is_active = !$client->is_active;
        $client->save();

        $estado = $client->is_active ? 'activado' : 'desactivado';

        return response()->json([
            'message'   => "Cliente {$estado}.",
            'is_active' => $client->is_active,
        ]);
    }
}
