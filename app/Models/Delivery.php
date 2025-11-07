<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Delivery extends Model
{
    use HasFactory;

    protected $table = 'deliveries';
    protected $primaryKey = 'iddelivery_INT';

    protected $fillable = [
        'vehicles_idvehicle_INT',
        'delivery_address',
        'delivery_date',
        'status',
        'notes',
    ];

    protected $casts = [
        'delivery_date' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the vehicle for this delivery.
     */
    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class, 'vehicles_idvehicle_INT', 'idvehicle_INT');
    }

    /**
     * Get all orders for this delivery.
     */
    public function orders()
    {
        return $this->hasMany(Order::class, 'deliveries_iddelivery_INT', 'iddelivery_INT');
    }

    /**
     * Scope for dynamic includes
     */
    public function scopeInclude(Builder $query, $includes)
    {
        $includesArray = is_array($includes) ? $includes : explode(',', $includes);
        
        $allowedIncludes = ['vehicle', 'orders', 'orders.user'];
        $validIncludes = array_intersect($includesArray, $allowedIncludes);

        if (!empty($validIncludes)) {
            $query->with($validIncludes);
        }

        return $query;
    }

    /**
     * Scope for filtering deliveries
     */
    public function scopeFilter(Builder $query, array $filters)
    {
        if (isset($filters['vehicle_id'])) {
            $query->where('vehicles_idvehicle_INT', $filters['vehicle_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['from_date'])) {
            $query->whereDate('delivery_date', '>=', $filters['from_date']);
        }

        if (isset($filters['to_date'])) {
            $query->whereDate('delivery_date', '<=', $filters['to_date']);
        }

        if (isset($filters['address'])) {
            $query->where('delivery_address', 'like', '%' . $filters['address'] . '%');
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

            $allowedFields = ['delivery_date', 'status', 'created_at', 'updated_at'];
            
            if (in_array($sortField, $allowedFields)) {
                $query->orderBy($sortField, $direction);
            }
        }

        return $query;
    }
}