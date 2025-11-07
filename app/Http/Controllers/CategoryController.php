<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/categories?include=company,products,services&filter[name]=electronics&sort=-created_at
     */
    public function index(Request $request)
    {
        $query = Category::query();

        // Include relationships
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['company', 'products', 'services'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $query->with($validIncludes);
            }
        }

        // Apply filters
        if ($request->has('filter')) {
            $filters = $request->input('filter');
            
            if (isset($filters['name'])) {
                $query->where('name', 'like', '%' . $filters['name'] . '%');
            }
            
            if (isset($filters['description'])) {
                $query->where('description', 'like', '%' . $filters['description'] . '%');
            }
            
            if (isset($filters['company_id'])) {
                $query->where('companies_idcompany_INT', $filters['company_id']);
            }
        }

        // Apply sorting
        if ($request->has('sort')) {
            $sortFields = explode(',', $request->input('sort'));
            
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
        }

        $perPage = $request->input('per_page', 15);
        $categories = $query->paginate($perPage);

        return response()->json($categories, 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/categories
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:45',
            'description' => 'required|string|max:255',
            'companies_idcompany_INT' => 'required|exists:companies,idcompany_INT',
        ]);

        $category = Category::create($validated);

        // Load relationships if requested
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $category->load($includes);
        }

        return response()->json([
            'message' => 'Categoría creada exitosamente',
            'data' => $category
        ], 201);
    }

    /**
     * Display the specified resource.
     * GET /api/categories/{id}?include=company,products,services
     */
    public function show(Request $request, Category $category)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['company', 'products', 'services'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $category->load($validIncludes);
            }
        }

        return response()->json([
            'data' => $category
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT/PATCH /api/categories/{id}
     */
    public function update(Request $request, Category $category)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:45',
            'description' => 'sometimes|string|max:255',
            'companies_idcompany_INT' => 'sometimes|exists:companies,idcompany_INT',
        ]);

        $category->update($validated);

        // Load relationships if requested
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $category->load($includes);
        }

        return response()->json([
            'message' => 'Categoría actualizada exitosamente',
            'data' => $category
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/categories/{id}
     */
    public function destroy(Category $category)
    {
        
        if ($category->products()->count() > 0 || $category->services()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar la categoría porque tiene productos o servicios asociados',
                'error' => 'CATEGORY_HAS_DEPENDENCIES'
            ], 409);
        }

        $category->delete();

        return response()->json([
            'message' => 'Categoría eliminada exitosamente'
        ], 200);
    }

    /**
     * Get all products for a specific category.
     * GET /api/categories/{id}/products
     */
    public function products(Request $request, Category $category)
    {
        $query = $category->products();

    
        if ($request->has('filter')) {
            $filters = $request->input('filter');
            
            if (isset($filters['min_price'])) {
                $query->where('price', '>=', $filters['min_price']);
            }
            
            if (isset($filters['max_price'])) {
                $query->where('price', '<=', $filters['max_price']);
            }
        }

        $perPage = $request->input('per_page', 15);
        $products = $query->paginate($perPage);

        return response()->json($products, 200);
    }

    /**
     * Get all services for a specific category.
     * GET /api/categories/{id}/services
     */
    public function services(Request $request, Category $category)
    {
        $query = $category->services();

       
        if ($request->has('filter')) {
            $filters = $request->input('filter');
            
            if (isset($filters['min_price'])) {
                $query->where('price', '>=', $filters['min_price']);
            }
            
            if (isset($filters['max_price'])) {
                $query->where('price', '<=', $filters['max_price']);
            }
        }

        $perPage = $request->input('per_page', 15);
        $services = $query->paginate($perPage);

        return response()->json($services, 200);
    }

    /**
     * Get category statistics.
     * GET /api/categories/{id}/stats
     */
    public function stats(Category $category)
    {
        $category->load(['products', 'services']);

        $stats = [
            'total_products' => $category->products->count(),
            'total_services' => $category->services->count(),
            'total_product_value' => $category->products->sum(function($product) {
                return $product->price * $product->quantity;
            }),
            'average_product_price' => $category->products->avg('price'),
            'average_service_price' => $category->services->avg('price'),
        ];

        return response()->json([
            'data' => $stats
        ], 200);
    }
}