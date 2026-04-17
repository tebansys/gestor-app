<?php

namespace App\Http\Controllers;

/**
 * @OA\Info(
 *     title="Gestor — Orders API",
 *     version="1.0.0",
 *     description="Microservicio de clientes y pedidos. Requiere token JWT generado por el Auth Service (.NET).",
 *     @OA\Contact(email="admin@gestor.com")
 * )
 *
 * @OA\Server(
 *     url="http://localhost:8000/api",
 *     description="Servidor de desarrollo"
 * )
 *
 * @OA\SecurityScheme(
 *     securityScheme="bearerAuth",
 *     type="http",
 *     scheme="bearer",
 *     bearerFormat="JWT",
 *     description="Token JWT obtenido desde POST /api/auth/login del Auth Service"
 * )
 *
 * @OA\Tag(name="Health",     description="Estado del servicio")
 * @OA\Tag(name="Clientes",   description="CRUD de clientes")
 * @OA\Tag(name="Pedidos",    description="CRUD de pedidos con filtros y cambio de estado")
 * @OA\Tag(name="Dashboard",  description="Estadísticas y datos para gráficas")
 *
 * Schemas globales reutilizados en múltiples endpoints:
 *
 * @OA\Schema(
 *     schema="Client",
 *     @OA\Property(property="id",         type="integer", example=1),
 *     @OA\Property(property="name",        type="string",  example="Ana Gómez"),
 *     @OA\Property(property="email",       type="string",  example="ana@ejemplo.com"),
 *     @OA\Property(property="phone",       type="string",  example="0991234567", nullable=true),
 *     @OA\Property(property="address",     type="string",  example="Quito, Ecuador",  nullable=true),
 *     @OA\Property(property="is_active",   type="boolean", example=true),
 *     @OA\Property(property="created_at",  type="string",  format="date-time"),
 *     @OA\Property(property="updated_at",  type="string",  format="date-time")
 * )
 *
 * @OA\Schema(
 *     schema="Order",
 *     @OA\Property(property="id",          type="integer", example=1),
 *     @OA\Property(property="client_id",   type="integer", example=1),
 *     @OA\Property(property="title",       type="string",  example="Pedido #001"),
 *     @OA\Property(property="description", type="string",  example="Descripción del pedido", nullable=true),
 *     @OA\Property(property="total",       type="number",  format="float", example=250.00),
 *     @OA\Property(property="status",      type="string",  enum={"pending","completed","cancelled"}, example="pending"),
 *     @OA\Property(property="order_date",  type="string",  format="date-time"),
 *     @OA\Property(property="created_at",  type="string",  format="date-time"),
 *     @OA\Property(property="updated_at",  type="string",  format="date-time"),
 *     @OA\Property(property="client",      ref="#/components/schemas/Client", nullable=true)
 * )
 *
 * @OA\Schema(
 *     schema="PaginatedClients",
 *     @OA\Property(property="data",         type="array", @OA\Items(ref="#/components/schemas/Client")),
 *     @OA\Property(property="total",        type="integer", example=50),
 *     @OA\Property(property="per_page",     type="integer", example=10),
 *     @OA\Property(property="current_page", type="integer", example=1),
 *     @OA\Property(property="last_page",    type="integer", example=5)
 * )
 *
 * @OA\Schema(
 *     schema="PaginatedOrders",
 *     @OA\Property(property="data",         type="array", @OA\Items(ref="#/components/schemas/Order")),
 *     @OA\Property(property="total",        type="integer", example=20),
 *     @OA\Property(property="per_page",     type="integer", example=10),
 *     @OA\Property(property="current_page", type="integer", example=1),
 *     @OA\Property(property="last_page",    type="integer", example=2)
 * )
 *
 * @OA\Schema(
 *     schema="ErrorMessage",
 *     @OA\Property(property="message", type="string", example="Descripción del error")
 * )
 */
class SwaggerInfo {}
