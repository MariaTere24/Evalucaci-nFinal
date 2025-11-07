<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Category extends Model
{
    use HasFactory;

    protected $table = 'categories';
    protected $primaryKey = 'idcategory_INT';

    protected $fillable = [
        'name',
        'description',
        'companies_idcompany_INT',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the company that owns the category.
     */
    public function company()
    {
        return $this->belongsTo(Company::class, 'companies_idcompany_INT', 'idcompany_INT');
    }

    /**
     * Get all products for this category.
     */
    public function products()
    {
        return $this->hasMany(Product::class, 'categories_idcategory_INT', 'idcategory_INT');
    }

    /**
     * Get all services for this category.
     */
    public function services()
    {
        return $this->hasMany(Service::class, 'categories_idcategory_INT', 'idcategory_INT');
    }

    public function scopeInclude(Builder $query, $includes)
    {
        $includesArray = is_array($includes) ? $includes : explode(',', $includes);
        
        $allowedIncludes = [
            'company',
            'products',
            'services',
            'products.company',
            'services.company',
        ];
        
        $validIncludes = array_intersect($includesArray, $allowedIncludes);

        if (!empty($validIncludes)) {
            $query->with($validIncludes);
        }

        return $query;
    }

    /**
     * Scope for filtering categories
     */
    public function scopeFilter(Builder $query, array $filters)
    {
        if (isset($filters['name'])) {
            $query->where('name', 'like', '%' . $filters['name'] . '%');
        }

        if (isset($filters['description'])) {
            $query->where('description', 'like', '%' . $filters['description'] . '%');
        }

        if (isset($filters['company_id'])) {
            $query->where('companies_idcompany_INT', $filters['company_id']);
        }

        return $query;
    }

    /**
     * Scope for sorting categories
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

            $allowedFields = ['name', 'created_at', 'updated_at'];
            
            if (in_array($sortField, $allowedFields)) {
                $query->orderBy($sortField, $direction);
            }
        }

        return $query;
    }
}