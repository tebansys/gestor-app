<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Modelo Eloquent para la tabla 'orders'.
 * Estado posible: 'pending' | 'completed' | 'cancelled'
 */
class Order extends Model
{
    use HasFactory;

    protected $table    = 'orders';
    protected $fillable = [
        'client_id', 'title', 'description',
        'status', 'total', 'order_date',
    ];

    protected $casts = [
        'total'      => 'decimal:2',
        'order_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Constantes de estado para no usar strings sueltos en el código
    const STATUS_PENDING   = 'pending';
    const STATUS_COMPLETED = 'completed';
    const STATUS_CANCELLED = 'cancelled';

    const STATUSES = [self::STATUS_PENDING, self::STATUS_COMPLETED, self::STATUS_CANCELLED];

    // Un pedido pertenece a un cliente
    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }

    // Scopes de filtro
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByClient($query, int $clientId)
    {
        return $query->where('client_id', $clientId);
    }

    public function scopeFromDate($query, string $date)
    {
        return $query->whereDate('order_date', '>=', $date);
    }

    public function scopeToDate($query, string $date)
    {
        return $query->whereDate('order_date', '<=', $date);
    }
}
