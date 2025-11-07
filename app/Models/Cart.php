<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Cart extends Model
{
    use HasFactory;

    protected $table = 'carts';
    protected $primaryKey = 'idcart_INT';

    protected $fillable = [
        'users_iduser_INT',
        'total',
        'status',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the cart.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'users_iduser_INT', 'iduser_INT');
    }

    /**
     * Get all products in this cart (many-to-many).
     */
    public function products()
    {
        return $this->belongsToMany(
            Product::class,
            'cart_has_products',
            'carts_idcart_INT',
            'products_idproduct_INT'
        )->withPivot('quantity', 'subtotal')->withTimestamps();
    }

    /**
     * Get all services in this cart (many-to-many).
     */
    public function services()
    {
        return $this->belongsToMany(
            Service::class,
            'cart_has_services',
            'carts_idcart_INT',
            'services_idservice_INT'
        )->withPivot('quantity', 'subtotal')->withTimestamps();
    }

    /**
     * Scope for dynamic includes
     */
    public function scopeInclude(Builder $query, $includes)
    {
        $includesArray = is_array($includes) ? $includes : explode(',', $includes);
        
        $allowedIncludes = ['user', 'products', 'services'];
        $validIncludes = array_intersect($includesArray, $allowedIncludes);

        if (!empty($validIncludes)) {
            $query->with($validIncludes);
        }

        return $query;
    }

    /**
     * Scope for filtering carts
     */
    public function scopeFilter(Builder $query, array $filters)
    {
        if (isset($filters['user_id'])) {
            $query->where('users_iduser_INT', $filters['user_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['min_total'])) {
            $query->where('total', '>=', $filters['min_total']);
        }

        if (isset($filters['max_total'])) {
            $query->where('total', '<=', $filters['max_total']);
        }

        return $query;
    }

    /**
     * Scope for sorting
     */
    public function scopeSort(Builder $query, $sort)
    {
        $sortFields = is_array($sort) ? $sort : explode(',', $sort);

        foreach ($sortFields as $sortField) {
            $direction = 'asc';
            
            if (strpos($sortField, '-') === 0) {
                $direction = 'desc';
                $sortField = substr($sortField, 1);
            }

            $allowedFields = ['total', 'status', 'created_at', 'updated_at'];
            
            if (in_array($sortField, $allowedFields)) {
                $query->orderBy($sortField, $direction);
            }
        }

        return $query;
    }
}