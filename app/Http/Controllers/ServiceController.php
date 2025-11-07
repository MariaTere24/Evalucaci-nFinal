<?php

namespace App\Http\Controllers;

use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/services?include=category,company&filter[name]=consulting&sort=-price
     */
    public function index(Request $request)
    {
        $query = Service::query();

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
        $services = $query->paginate($perPage);

        return response()->json($services, 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/services
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:45',
            'description' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'image' => 'nullable|string|max:255',
            'categories_idcategory_INT' => 'required|exists:categories,idcategory_INT',
            'companies_idcompany_INT' => 'required|exists:companies,idcompany_INT',
        ]);

        $service = Service::create($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $service->load($includes);
        }

        return response()->json([
            'message' => 'Servicio creado exitosamente',
            'data' => $service
        ], 201);
    }

    /**
     * Display the specified resource.
     * GET /api/services/{id}?include=category,company
     */
    public function show(Request $request, Service $service)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['category', 'company', 'category.company'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $service->load($validIncludes);
            }
        }

        return response()->json([
            'data' => $service
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT/PATCH /api/services/{id}
     */
    public function update(Request $request, Service $service)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:45',
            'description' => 'sometimes|string|max:255',
            'price' => 'sometimes|numeric|min:0',
            'image' => 'nullable|string|max:255',
            'categories_idcategory_INT' => 'sometimes|exists:categories,idcategory_INT',
            'companies_idcompany_INT' => 'sometimes|exists:companies,idcompany_INT',
        ]);

        $service->update($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $service->load($includes);
        }

        return response()->json([
            'message' => 'Servicio actualizado exitosamente',
            'data' => $service
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/services/{id}
     */
    public function destroy(Service $service)
    {
        $service->delete();

        return response()->json([
            'message' => 'Servicio eliminado exitosamente'
        ], 200);
    }
}