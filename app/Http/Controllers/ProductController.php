<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/products?include=category,company&filter[name]=laptop&filter[min_price]=1000&sort=-price
     */
    public function index(Request $request)
    {
        $query = Product::query();

       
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
        $products = $query->paginate($perPage);

        return response()->json($products, 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/products
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:45',
            'description' => 'required|string|max:45',
            'price' => 'required|numeric|min:0',
            'quantity' => 'required|integer|min:0',
            'image' => 'required|string|max:45',
            'categories_idcategory_INT' => 'required|exists:categories,idcategory_INT',
            'companies_idcompany_INT' => 'required|exists:companies,idcompany_INT',
        ]);

        $product = Product::create($validated);

        return response()->json([
            'message' => 'Producto creado exitosamente',
            'data' => $product
        ], 201);
    }

    /**
     * Display the specified resource.
     * GET /api/products/{id}?include=category,company
     */
    public function show(Request $request, Product $product)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $product->load($includes);
        }

        return response()->json([
            'data' => $product
        ], 200);
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:45',
            'description' => 'sometimes|string|max:45',
            'price' => 'sometimes|numeric|min:0',
            'quantity' => 'sometimes|integer|min:0',
            'image' => 'sometimes|string|max:45',
            'categories_idcategory_INT' => 'sometimes|exists:categories,idcategory_INT',
            'companies_idcompany_INT' => 'sometimes|exists:companies,idcompany_INT',
        ]);

        $product->update($validated);

        return response()->json([
            'message' => 'Producto actualizado exitosamente',
            'data' => $product
        ], 200);
    }


    public function destroy(Product $product)
    {
        $product->delete();

        return response()->json([
            'message' => 'Producto eliminado exitosamente'
        ], 200);
    }
}