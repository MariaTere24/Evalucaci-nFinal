<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/orders?include=user,delivery,products,services&filter[user_id]=1&filter[status]=pending
     */
    public function index(Request $request)
    {
        $query = Order::query();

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
        $orders = $query->paginate($perPage);

        return response()->json($orders, 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/orders
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'users_iduser_INT' => 'required|exists:users,iduser_INT',
            'deliveries_iddelivery_INT' => 'nullable|exists:deliveries,iddelivery_INT',
            'payment_method' => 'required|in:cash,card,transfer,paypal',
            'status' => 'sometimes|in:pending,processing,completed,cancelled',
        ]);

        $validated['total'] = 0.00;
        $validated['order_date'] = now();
        $validated['status'] = $validated['status'] ?? 'pending';

        $order = Order::create($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $order->load($includes);
        }

        return response()->json([
            'message' => 'Orden creada exitosamente',
            'data' => $order
        ], 201);
    }

    /**
     * Create order from cart.
     * POST /api/orders/from-cart/{cart}
     */
    public function createFromCart(Request $request, Cart $cart)
    {
        $validated = $request->validate([
            'deliveries_iddelivery_INT' => 'nullable|exists:deliveries,iddelivery_INT',
            'payment_method' => 'required|in:cash,card,transfer,paypal',
        ]);

        DB::beginTransaction();

        try {
            // Create order
            $order = Order::create([
                'users_iduser_INT' => $cart->users_iduser_INT,
                'deliveries_iddelivery_INT' => $validated['deliveries_iddelivery_INT'] ?? null,
                'total' => $cart->total,
                'status' => 'pending',
                'payment_method' => $validated['payment_method'],
                'order_date' => now(),
            ]);

            // Transfer products from cart to order
            foreach ($cart->products as $product) {
                $order->products()->attach($product->idproduct_INT, [
                    'quantity' => $product->pivot->quantity,
                    'price' => $product->price,
                    'subtotal' => $product->pivot->subtotal,
                ]);
            }

            // Transfer services from cart to order
            foreach ($cart->services as $service) {
                $order->services()->attach($service->idservice_INT, [
                    'quantity' => $service->pivot->quantity,
                    'price' => $service->price,
                    'subtotal' => $service->pivot->subtotal,
                ]);
            }

            // Clear and mark cart as completed
            $cart->products()->detach();
            $cart->services()->detach();
            $cart->update(['status' => 'completed']);

            DB::commit();

            $order->load(['products', 'services', 'user', 'delivery']);

            return response()->json([
                'message' => 'Orden creada desde el carrito exitosamente',
                'data' => $order
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'message' => 'Error al crear la orden',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     * GET /api/orders/{id}?include=user,delivery,products,services
     */
    public function show(Request $request, Order $order)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['user', 'delivery', 'products', 'services', 'delivery.vehicle'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $order->load($validIncludes);
            }
        }

        return response()->json([
            'data' => $order
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT/PATCH /api/orders/{id}
     */
    public function update(Request $request, Order $order)
    {
        $validated = $request->validate([
            'deliveries_iddelivery_INT' => 'sometimes|exists:deliveries,iddelivery_INT',
            'status' => 'sometimes|in:pending,processing,completed,cancelled',
            'payment_method' => 'sometimes|in:cash,card,transfer,paypal',
        ]);

        $order->update($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $order->load($includes);
        }

        return response()->json([
            'message' => 'Orden actualizada exitosamente',
            'data' => $order
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/orders/{id}
     */
    public function destroy(Order $order)
    {
        if ($order->status === 'completed') {
            return response()->json([
                'message' => 'No se puede eliminar una orden completada'
            ], 409);
        }

        $order->products()->detach();
        $order->services()->detach();
        $order->delete();

        return response()->json([
            'message' => 'Orden eliminada exitosamente'
        ], 200);
    }

    /**
     * Get order statistics.
     * GET /api/orders/{order}/stats
     */
    public function stats(Order $order)
    {
        $order->load(['products', 'services']);

        $stats = [
            'total_products' => $order->products->sum('pivot.quantity'),
            'total_services' => $order->services->sum('pivot.quantity'),
            'products_subtotal' => $order->products->sum('pivot.subtotal'),
            'services_subtotal' => $order->services->sum('pivot.subtotal'),
            'total' => $order->total,
            'status' => $order->status,
            'order_date' => $order->order_date,
        ];

        return response()->json([
            'data' => $stats
        ], 200);
    }
}