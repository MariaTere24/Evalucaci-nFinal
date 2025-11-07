<?php

namespace App\Http\Controllers;

use App\Models\Company;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/companies?include=categories,products,services&filter[name]=tech&sort=-created_at
     */
    public function index(Request $request)
    {
        $query = Company::query();

        if ($request->has('include')) {
            $query->include($request->input('include'));
        }

        if ($request->has('filter')) {
            $query->filter($request->input('filter'));
        }

        if ($request->has('sort')) {
            $query->sort($request->input('sort'));
        }

        $perPage = $request->input('per_page', 15);
        $companies = $query->paginate($perPage);

        return response()->json($companies, 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/companies
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:45',
            'description' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'website' => 'nullable|url|max:100',
        ]);

        $company = Company::create($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $company->load($includes);
        }

        return response()->json([
            'message' => 'Compañía creada exitosamente',
            'data' => $company
        ], 201);
    }

    /**
     * Display the specified resource.
     * GET /api/companies/{id}?include=categories,products,services
     */
    public function show(Request $request, Company $company)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['categories', 'products', 'services', 'categories.products', 'categories.services'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $company->load($validIncludes);
            }
        }

        return response()->json([
            'data' => $company
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT/PATCH /api/companies/{id}
     */
    public function update(Request $request, Company $company)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:45',
            'description' => 'nullable|string|max:255',
            'address' => 'nullable|string|max:100',
            'phone' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:100',
            'website' => 'nullable|url|max:100',
        ]);

        $company->update($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $company->load($includes);
        }

        return response()->json([
            'message' => 'Compañía actualizada exitosamente',
            'data' => $company
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/companies/{id}
     */
    public function destroy(Company $company)
    {
        if ($company->categories()->count() > 0 || 
            $company->products()->count() > 0 || 
            $company->services()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar la compañía porque tiene datos asociados'
            ], 409);
        }

        $company->delete();

        return response()->json([
            'message' => 'Compañía eliminada exitosamente'
        ], 200);
    }

    /**
     * Get all categories for a company.
     * GET /api/companies/{company}/categories
     */
    public function categories(Request $request, Company $company)
    {
        $query = $company->categories();

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $query->with($includes);
        }

        $perPage = $request->input('per_page', 15);
        $categories = $query->paginate($perPage);

        return response()->json($categories, 200);
    }

    /**
     * Get all products for a company.
     * GET /api/companies/{company}/products
     */
    public function products(Request $request, Company $company)
    {
        $query = $company->products();

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $query->with($includes);
        }

        if ($request->has('filter')) {
            $filters = $request->input('filter');
      if (isset($filters['min_price'])) {
                $query->where('price', '>=', $filters['min_price']);
            }
            
            if (isset($filters['max_price'])) {
                $query->where('price', '<=', $filters['max_price']);
            }

            if (isset($filters['category_id'])) {
                $query->where('categories_idcategory_INT', $filters['category_id']);
            }
        }

        $perPage = $request->input('per_page', 15);
        $products = $query->paginate($perPage);

        return response()->json($products, 200);
    }

    /**
     * Get all services for a company.
     * GET /api/companies/{company}/services
     */
    public function services(Request $request, Company $company)
    {
        $query = $company->services();

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $query->with($includes);
        }

        if ($request->has('filter')) {
            $filters = $request->input('filter');
            
            if (isset($filters['min_price'])) {
                $query->where('price', '>=', $filters['min_price']);
            }
            
            if (isset($filters['max_price'])) {
                $query->where('price', '<=', $filters['max_price']);
            }

            if (isset($filters['category_id'])) {
                $query->where('categories_idcategory_INT', $filters['category_id']);
            }
        }

        $perPage = $request->input('per_page', 15);
        $services = $query->paginate($perPage);

        return response()->json($services, 200);
    }

    /**
     * Get company statistics.
     * GET /api/companies/{company}/stats
     */
    public function stats(Company $company)
    {
        $company->load(['categories', 'products', 'services']);

        $stats = [
            'total_categories' => $company->categories->count(),
            'total_products' => $company->products->count(),
            'total_services' => $company->services->count(),
            'total_product_value' => $company->products->sum(function($product) {
                return $product->price * $product->quantity;
            }),
            'average_product_price' => $company->products->avg('price'),
            'average_service_price' => $company->services->avg('price'),
        ];

        return response()->json([
            'data' => $stats
        ], 200);
    }
}      