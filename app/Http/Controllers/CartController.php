<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Product;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/carts?include=user,products,services&filter[user_id]=1&filter[status]=active
     */
    public function index(Request $request)
    {
        $query = Cart::query();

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
        $carts = $query->paginate($perPage);

        return response()->json($carts, 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/carts
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'users_iduser_INT' => 'required|exists:users,iduser_INT',
            'status' => 'required|in:active,completed,cancelled',
        ]);

        $validated['total'] = 0.00;

        $cart = Cart::create($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $cart->load($includes);
        }

        return response()->json([
            'message' => 'Carrito creado exitosamente',
            'data' => $cart
        ], 201);
    }

    /**
     * Display the specified resource.
     * GET /api/carts/{id}?include=user,products,services
     */
    public function show(Request $request, Cart $cart)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['user', 'products', 'services'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $cart->load($validIncludes);
            }
        }

        return response()->json([
            'data' => $cart
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT/PATCH /api/carts/{id}
     */
    public function update(Request $request, Cart $cart)
    {
        $validated = $request->validate([
            'status' => 'sometimes|in:active,completed,cancelled',
            'total' => 'sometimes|numeric|min:0',
        ]);

        $cart->update($validated);

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $cart->load($includes);
        }

        return response()->json([
            'message' => 'Carrito actualizado exitosamente',
            'data' => $cart
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/carts/{id}
     */
    public function destroy(Cart $cart)
    {
        // Delete pivot relationships first
        $cart->products()->detach();
        $cart->services()->detach();
        
        $cart->delete();

        return response()->json([
            'message' => 'Carrito eliminado exitosamente'
        ], 200);
    }

    /**
     * Add a product to the cart.
     * POST /api/carts/{cart}/products/{product}
     */
    public function addProduct(Request $request, Cart $cart, Product $product)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $quantity = $validated['quantity'];
        $subtotal = $product->price * $quantity;

        // Check if product already exists in cart
        if ($cart->products()->where('products_idproduct_INT', $product->idproduct_INT)->exists()) {
            // Update quantity
            $cart->products()->updateExistingPivot($product->idproduct_INT, [
                'quantity' => DB::raw("quantity + {$quantity}"),
                'subtotal' => DB::raw("subtotal + {$subtotal}"),
            ]);
        } else {
            // Add new product
            $cart->products()->attach($product->idproduct_INT, [
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ]);
        }

        // Update cart total
        $cart->update([
            'total' => DB::raw("total + {$subtotal}")
        ]);

        $cart->load('products');

        return response()->json([
            'message' => 'Producto agregado al carrito',
            'data' => $cart
        ], 200);
    }

    /**
     * Remove a product from the cart.
     * DELETE /api/carts/{cart}/products/{product}
     */
    public function removeProduct(Cart $cart, Product $product)
    {
        $pivot = $cart->products()->where('products_idproduct_INT', $product->idproduct_INT)->first();
        
        if (!$pivot) {
            return response()->json([
                'message' => 'Producto no encontrado en el carrito'
            ], 404);
        }

        $subtotal = $pivot->pivot->subtotal;

        $cart->products()->detach($product->idproduct_INT);

        // Update cart total
        $cart->update([
            'total' => DB::raw("total - {$subtotal}")
        ]);

        return response()->json([
            'message' => 'Producto eliminado del carrito'
        ], 200);
    }

    /**
     * Add a service to the cart.
     * POST /api/carts/{cart}/services/{service}
     */
    public function addService(Request $request, Cart $cart, Service $service)
    {
        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
        ]);

        $quantity = $validated['quantity'];
        $subtotal = $service->price * $quantity;

        if ($cart->services()->where('services_idservice_INT', $service->idservice_INT)->exists()) {
            $cart->services()->updateExistingPivot($service->idservice_INT, [
                'quantity' => DB::raw("quantity + {$quantity}"),
                'subtotal' => DB::raw("subtotal + {$subtotal}"),
            ]);
        } else {
            $cart->services()->attach($service->idservice_INT, [
                'quantity' => $quantity,
                'subtotal' => $subtotal,
            ]);
        }

        $cart->update([
            'total' => DB::raw("total + {$subtotal}")
        ]);

        $cart->load('services');

        return response()->json([
            'message' => 'Servicio agregado al carrito',
            'data' => $cart
        ], 200);
    }

    /**
     * Remove a service from the cart.
     * DELETE /api/carts/{cart}/services/{service}
     */
    public function removeService(Cart $cart, Service $service)
    {
        $pivot = $cart->services()->where('services_idservice_INT', $service->idservice_INT)->first();
        
        if (!$pivot) {
            return response()->json([
                'message' => 'Servicio no encontrado en el carrito'
            ], 404);
        }

        $subtotal = $pivot->pivot->subtotal;

        $cart->services()->detach($service->idservice_INT);

        $cart->update([
            'total' => DB::raw("total - {$subtotal}")
        ]);

        return response()->json([
            'message' => 'Servicio eliminado del carrito'
        ], 200);
    }

    /**
     * Clear all items from cart.
     * POST /api/carts/{cart}/clear
     */
    public function clear(Cart $cart)
    {
        $cart->products()->detach();
        $cart->services()->detach();
        
        $cart->update(['total' => 0]);

        return response()->json([
            'message' => 'Carrito vaciado exitosamente',
            'data' => $cart
        ], 200);
    }
}