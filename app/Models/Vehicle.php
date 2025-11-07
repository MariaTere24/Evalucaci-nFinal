<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Vehicle extends Model
{
    use HasFactory;

    protected $table = 'vehicles';
    protected $primaryKey = 'idvehicle_INT';

    protected $fillable = [
        'plate',
        'brand',
        'model',
        'year',
        'capacity',
        'status',
    ];

    protected $casts = [
        'year' => 'integer',
        'capacity' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all deliveries for this vehicle.
     */
    public function deliveries()
    {
        return $this->hasMany(Delivery::class, 'vehicles_idvehicle_INT', 'idvehicle_INT');
    }

    /**
     * Scope for dynamic includes
     */
    public function scopeInclude(Builder $query, $includes)
    {
        $includesArray = is_array($includes) ? $includes : explode(',', $includes);
        
        $allowedIncludes = ['deliveries', 'deliveries.orders'];
        $validIncludes = array_intersect($includesArray, $allowedIncludes);

        if (!empty($validIncludes)) {
            $query->with($validIncludes);
        }

        return $query;
    }

    /**
     * Scope for filtering vehicles
     */
    public function scopeFilter(Builder $query, array $filters)
    {
        if (isset($filters['plate'])) {
            $query->where('plate', 'like', '%' . $filters['plate'] . '%');
        }

        if (isset($filters['brand'])) {
            $query->where('brand', 'like', '%' . $filters['brand'] . '%');
        }

        if (isset($filters['model'])) {
            $query->where('model', 'like', '%' . $filters['model'] . '%');
        }

        if (isset($filters['year'])) {
            $query->where('year', $filters['year']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (isset($filters['min_capacity'])) {
            $query->where('capacity', '>=', $filters['min_capacity']);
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

            $allowedFields = ['plate', 'brand', 'year', 'capacity', 'status', 'created_at'];
            
            if (in_array($sortField, $allowedFields)) {
                $query->orderBy($sortField, $direction);
            }
        }

        return $query;
    }
}