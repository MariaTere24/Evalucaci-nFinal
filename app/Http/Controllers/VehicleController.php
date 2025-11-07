<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/vehicles?include=deliveries&filter[status]=active&sort=-year
     */
    public function index(Request $request)
    {
        $query = Vehicle::query();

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
        $vehicles = $query->paginate($perPage);

        return response()->json($vehicles, 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/vehicles
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'plate' => 'required|string|max:20|unique:vehicles,plate',
            'brand' => 'required|string|max:45',
            'model' => 'required|string|max:45',
            'year' => 'required|integer|min:1900|max:' . (date('Y') + 1),
            'capacity' => 'required|numeric|min:0',
            'status' => 'sometimes|in:active,inactive,maintenance',
        ]);

        $validated['status'] = $validated['status'] ?? 'active';

        $vehicle = Vehicle::create($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $vehicle->load($includes);
        }

        return response()->json([
            'message' => 'Vehículo creado exitosamente',
            'data' => $vehicle
        ], 201);
    }

    /**
     * Display the specified resource.
     * GET /api/vehicles/{id}?include=deliveries
     */
    public function show(Request $request, Vehicle $vehicle)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['deliveries', 'deliveries.orders'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $vehicle->load($validIncludes);
            }
        }

        return response()->json([
            'data' => $vehicle
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT/PATCH /api/vehicles/{id}
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'plate' => 'sometimes|string|max:20|unique:vehicles,plate,' . $vehicle->idvehicle_INT . ',idvehicle_INT',
            'brand' => 'sometimes|string|max:45',
            'model' => 'sometimes|string|max:45',
            'year' => 'sometimes|integer|min:1900|max:' . (date('Y') + 1),
            'capacity' => 'sometimes|numeric|min:0',
            'status' => 'sometimes|in:active,inactive,maintenance',
        ]);

        $vehicle->update($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $vehicle->load($includes);
        }

        return response()->json([
            'message' => 'Vehículo actualizado exitosamente',
            'data' => $vehicle
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/vehicles/{id}
     */
    public function destroy(Vehicle $vehicle)
    {
        if ($vehicle->deliveries()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar el vehículo porque tiene entregas asociadas'
            ], 409);
        }

        $vehicle->delete();

        return response()->json([
            'message' => 'Vehículo eliminado exitosamente'
        ], 200);
    }

    /**
     * Get deliveries for a specific vehicle.
     * GET /api/vehicles/{vehicle}/deliveries
     */
    public function deliveries(Request $request, Vehicle $vehicle)
    {
        $query = $vehicle->deliveries();

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $query->with($includes);
        }

        if ($request->has('filter')) {
            $filters = $request->input('filter');
            
            if (isset($filters['status'])) {
                $query->where('status', $filters['status']);
            }
        }

        $perPage = $request->input('per_page', 15);
        $deliveries = $query->paginate($perPage);

        return response()->json($deliveries, 200);
    }

    /**
     * Get vehicle statistics.
     * GET /api/vehicles/{vehicle}/stats
     */
    public function stats(Vehicle $vehicle)
    {
        $vehicle->load('deliveries');

        $stats = [
            'total_deliveries' => $vehicle->deliveries->count(),
            'pending_deliveries' => $vehicle->deliveries->where('status', 'pending')->count(),
            'completed_deliveries' => $vehicle->deliveries->where('status', 'delivered')->count(),
            'failed_deliveries' => $vehicle->deliveries->where('status', 'failed')->count(),
        ];

        return response()->json([
            'data' => $stats
        ], 200);
    }
}