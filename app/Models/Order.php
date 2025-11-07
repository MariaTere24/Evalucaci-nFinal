<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';
    protected $primaryKey = 'idorder_INT';

    protected $fillable = [
        'users_iduser_INT',
        'deliveries_iddelivery_INT',
        'total',
        'status',
        'payment_method',
        'order_date',
    ];

    protected $casts = [
        'total' => 'decimal:2',
        'order_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the user that owns the order.
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'users_iduser_INT', 'iduser_INT');
    }

    /**
     * Get the delivery for this order.
     */
    public function delivery()
    {
        return $this->belongsTo(Delivery::class, 'deliveries_iddelivery_INT', 'iddelivery_INT');
    }

    /**
     * Get all products in this order (many-to-many).
     */
    public function products()
    {
        return $this->belongsToMany(
            Product::class,
            'order_has_products',
            'orders_idorder_INT',
            'products_idproduct_INT'
        )->withPivot('quantity', 'price', 'subtotal')->withTimestamps();
    }

    /**
     * Get all services in this order (many-to-many).
     */
    public function services()
    {
        return $this->belongsToMany(
            Service::class,
            'order_has_services',
            'orders_idorder_INT',
            'services_idservice_INT'
        )->withPivot('quantity', 'price', 'subtotal')->withTimestamps();
    }

    /**
     * Scope for dynamic includes
     */
    public function scopeInclude(Builder $query, $includes)
    {
        $includesArray = is_array($includes) ? $includes : explode(',', $includes);
        
        $allowedIncludes = [
            'user',
            'delivery',
            'products',
            'services',
            'delivery.vehicle',
        ];
        
        $validIncludes = array_intersect($includesArray, $allowedIncludes);

        if (!empty($validIncludes)) {
            $query->with($validIncludes);
        }

        return $query;
    }

    /**
     * Scope for filtering orders
     */
    public function scopeFilter(Builder $query, array $filters)
    {
        if (isset($filters['user_id'])) {
            $query->where('users_iduser_INT', $filters['user_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['payment_method'])) {
            $query->where('payment_method', $filters['payment_method']);
        }

        if (isset($filters['min_total'])) {
            $query->where('total', '>=', $filters['min_total']);
        }

        if (isset($filters['max_total'])) {
            $query->where('total', '<=', $filters['max_total']);
        }

        if (isset($filters['from_date'])) {
            $query->whereDate('order_date', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->whereDate('order_date', '<=', $filters['to_date']);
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

            $allowedFields = ['total', 'status', 'order_date', 'created_at', 'updated_at'];
            
            if (in_array($sortField, $allowedFields)) {
                $query->orderBy($sortField, $direction);
            }
        }

        return $query;
    }
}