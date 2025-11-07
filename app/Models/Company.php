<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Company extends Model
{
    use HasFactory;

    protected $table = 'companies';
    protected $primaryKey = 'idcompany_INT';

    protected $fillable = [
        'name',
        'description',
        'address',
        'phone',
        'email',
        'website',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get all categories for this company.
     */
    public function categories()
    {
        return $this->hasMany(Category::class, 'companies_idcompany_INT', 'idcompany_INT');
    }

    /**
     * Get all products for this company.
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'companies_idcompany_INT', 'idcompany_INT');
    }

    /**
     * Get all services for this company.
     */
    public function services()
    {
        return $this->hasMany(Service::class, 'companies_idcompany_INT', 'idcompany_INT');
    }

    /**
     * Get products through categories (hasManyThrough).
     */
    public function categoryProducts()
    {
        return $this->hasManyThrough(
            Product::class,
            Category::class,
            'companies_idcompany_INT',
            'categories_idcategory_INT',
            'idcompany_INT',
            'idcategory_INT'
        );
    }

    /**
     * Get services through categories (hasManyThrough).
     */
    public function categoryServices()
    {
        return $this->hasManyThrough(
            Service::class,
            Category::class,
            'companies_idcompany_INT',
            'categories_idcategory_INT',
            'idcompany_INT',
            'idcategory_INT'
        );
    }

    /**
     * Scope for dynamic includes (eager loading relationships)
     */
    public function scopeInclude(Builder $query, $includes)
    {
        $includesArray = is_array($includes) ? $includes : explode(',', $includes);
        
        $allowedIncludes = [
            'categories',
            'products',
            'services',
            'categories.products',
            'categories.services',
        ];
        
        $validIncludes = array_intersect($includesArray, $allowedIncludes);

        if (!empty($validIncludes)) {
            $query->with($validIncludes);
        }

        return $query;
    }

    /**
     * Scope for filtering companies
     */
    public function scopeFilter(Builder $query, array $filters)
    {
        if (isset($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }

        if (isset($filters['email'])) {
            $query->where('email', 'like', '%' . $filters['email'] . '%');
        }

        if (isset($filters['phone'])) {
            $query->where('phone', 'like', '%' . $filters['phone'] . '%');
        }

        if (isset($filters['address'])) {
            $query->where('address', 'like', '%' . $filters['address'] . '%');
        }

        return $query;
    }

    /**
     * Scope for sorting companies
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

            $allowedFields = ['name', 'email', 'created_at', 'updated_at'];
            
            if (in_array($sortField, $allowedFields)) {
                $query->orderBy($sortField, $direction);
            }
        }

        return $query;
    }
}