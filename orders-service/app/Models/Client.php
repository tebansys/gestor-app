<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * Modelo Eloquent para la tabla 'clients'.
 * Laravel usa snake_case por convención → coincide exactamente con la tabla SQL.
 */
class Client extends Model
{
    use HasFactory;

    protected $table    = 'clients';
    protected $fillable = ['name', 'email', 'phone', 'address', 'is_active'];

    protected $casts = [
        'is_active'  => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Un cliente tiene muchos pedidos
    public function orders()
    {
        return $this->hasMany(Order::class, 'client_id');
    }

    // Scope para filtrar solo clientes activos: Client::active()->get()
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }
}
