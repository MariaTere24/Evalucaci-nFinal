<?php

namespace App\Http\Controllers;

use App\Models\Delivery;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/deliveries?include=vehicle,orders&filter[status]=pending&sort=-delivery_date
     */
    public function index(Request $request)
    {
        $query = Delivery::query();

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
        $deliveries = $query->paginate($perPage);

        return response()->json($deliveries, 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/deliveries
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'vehicles_idvehicle_INT' => 'required|exists:vehicles,idvehicle_INT',
            'delivery_address' => 'required|string|max:255',
            'delivery_date' => 'required|date',
            'status' => 'sometimes|in:pending,in_transit,delivered,failed',
            'notes' => 'nullable|string|max:500',
        ]);

        $validated['status'] = $validated['status'] ?? 'pending';

        $delivery = Delivery::create($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $delivery->load($includes);
        }

        return response()->json([
            'message' => 'Entrega creada exitosamente',
            'data' => $delivery
        ], 201);
    }

    /**
     * Display the specified resource.
     * GET /api/deliveries/{id}?include=vehicle,orders
     */
    public function show(Request $request, Delivery $delivery)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['vehicle', 'orders', 'orders.user'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $delivery->load($validIncludes);
            }
        }

        return response()->json([
            'data' => $delivery
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT/PATCH /api/deliveries/{id}
     */
    public function update(Request $request, Delivery $delivery)
    {
        $validated = $request->validate([
            'vehicles_idvehicle_INT' => 'sometimes|exists:vehicles,idvehicle_INT',
            'delivery_address' => 'sometimes|string|max:255',
            'delivery_date' => 'sometimes|date',
            'status' => 'sometimes|in:pending,in_transit,delivered,failed',
            'notes' => 'nullable|string|max:500',
        ]);

        $delivery->update($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $delivery->load($includes);
        }

        return response()->json([
            'message' => 'Entrega actualizada exitosamente',
            'data' => $delivery
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/deliveries/{id}
     */
    public function destroy(Delivery $delivery)
    {
        if ($delivery->orders()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar la entrega porque tiene órdenes asociadas'
            ], 409);
        }

        $delivery->delete();

        return response()->json([
            'message' => 'Entrega eliminada exitosamente'
        ], 200);
    }

    /**
     * Get orders for a specific delivery.
     * GET /api/deliveries/{delivery}/orders
     */
    public function orders(Request $request, Delivery $delivery)
    {
        $query = $delivery->orders();

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $query->with($includes);
        }

        $perPage = $request->input('per_page', 15);
        $orders = $query->paginate($perPage);

        return response()->json($orders, 200);
    }
}