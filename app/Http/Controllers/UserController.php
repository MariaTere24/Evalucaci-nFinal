<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/users?include=roles,carts,orders
     */
    public function index(Request $request)
    {
        $query = User::query();

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['roles', 'carts', 'orders'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $query->with($validIncludes);
            }
        }

        $perPage = $request->input('per_page', 15);
        $users = $query->paginate($perPage);

        return response()->json($users, 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/users
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
        ]);

        $validated['password'] = Hash::make($validated['password']);

        $user = User::create($validated);

        return response()->json([
            'message' => 'Usuario creado exitosamente',
            'data' => $user
        ], 201);
    }

    /**
     * Display the specified resource.
     * GET /api/users/{id}?include=roles,carts,orders
     */
    public function show(Request $request, User $user)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['roles', 'carts', 'orders'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $user->load($validIncludes);
            }
        }

        return response()->json([
            'data' => $user
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT/PATCH /api/users/{id}
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->iduser_INT . ',iduser_INT',
            'password' => 'sometimes|string|min:8',
            'phone' => 'nullable|string|max:20',
            'address' => 'nullable|string|max:255',
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        return response()->json([
            'message' => 'Usuario actualizado exitosamente',
            'data' => $user
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/users/{id}
     */
    public function destroy(User $user)
    {
        // Check for associated data
        if ($user->carts()->count() > 0 || $user->orders()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar el usuario porque tiene carritos u órdenes asociadas'
            ], 409);
        }

        $user->roles()->detach();
        $user->delete();

        return response()->json([
            'message' => 'Usuario eliminado exitosamente'
        ], 200);
    }

    /**
     * Get all carts for a user.
     * GET /api/users/{user}/carts
     */
    public function carts(Request $request, User $user)
    {
        $query = $user->carts();

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $query->with($includes);
        }

        $perPage = $request->input('per_page', 15);
        $carts = $query->paginate($perPage);

        return response()->json($carts, 200);
    }

    /**
     * Get all orders for a user.
     * GET /api/users/{user}/orders
     */
    public function orders(Request $request, User $user)
    {
        $query = $user->orders();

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
        $orders = $query->paginate($perPage);

        return response()->json($orders, 200);
    }

    /**
     * Assign role to user.
     * POST /api/users/{user}/roles/{role}
     */
    public function assignRole(User $user, $roleId)
    {
        if ($user->roles()->where('idrole_INT', $roleId)->exists()) {
            return response()->json([
                'message' => 'El usuario ya tiene este rol'
            ], 409);
        }

        $user->roles()->attach($roleId);

        return response()->json([
            'message' => 'Rol asignado exitosamente'
        ], 200);
    }

    /**
     * Remove role from user.
     * DELETE /api/users/{user}/roles/{role}
     */
    public function removeRole(User $user, $roleId)
    {
        $user->roles()->detach($roleId);

        return response()->json([
            'message' => 'Rol removido exitosamente'
        ], 200);
    }
}