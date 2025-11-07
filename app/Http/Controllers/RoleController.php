<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     * GET /api/roles?include=users
     */
    public function index(Request $request)
    {
        $query = Role::query();

        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['users'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $query->with($validIncludes);
            }
        }

        $roles = $query->get();

        return response()->json([
            'data' => $roles
        ], 200);
    }

    /**
     * Store a newly created resource in storage.
     * POST /api/roles
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:45|unique:roles,name',
            'description' => 'nullable|string|max:255',
        ]);

        $role = Role::create($validated);

        return response()->json([
            'message' => 'Rol creado exitosamente',
            'data' => $role
        ], 201);
    }

    /**
     * Display the specified resource.
     * GET /api/roles/{id}?include=users
     */
    public function show(Request $request, Role $role)
    {
        if ($request->has('include')) {
            $includes = explode(',', $request->input('include'));
            $allowedIncludes = ['users'];
            $validIncludes = array_intersect($includes, $allowedIncludes);
            
            if (!empty($validIncludes)) {
                $role->load($validIncludes);
            }
        }

        return response()->json([
            'data' => $role
        ], 200);
    }

    /**
     * Update the specified resource in storage.
     * PUT/PATCH /api/roles/{id}
     */
    public function update(Request $request, Role $role)
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:45|unique:roles,name,' . $role->idrole_INT . ',idrole_INT',
            'description' => 'nullable|string|max:255',
        ]);

        $role->update($validated);

        return response()->json([
            'message' => 'Rol actualizado exitosamente',
            'data' => $role
        ], 200);
    }

    /**
     * Remove the specified resource from storage.
     * DELETE /api/roles/{id}
     */
    public function destroy(Role $role)
    {
        if ($role->users()->count() > 0) {
            return response()->json([
                'message' => 'No se puede eliminar el rol porque tiene usuarios asociados'
            ], 409);
        }

        $role->delete();

        return response()->json([
            'message' => 'Rol eliminado exitosamente'
        ], 200);
    }

    /**
     * Get all users with this role.
     * GET /api/roles/{role}/users
     */
    public function users(Role $role)
    {
        $users = $role->users;

        return response()->json([
            'data' => $users
        ], 200);
    }

    /**
     * Assign role to user.
     * POST /api/roles/{role}/users/{user}
     */
    public function assignUser(Role $role, $userId)
    {
        $role->users()->attach($userId);

        return response()->json([
            'message' => 'Rol asignado al usuario exitosamente'
        ], 200);
    }

    /**
     * Remove role from user.
     * DELETE /api/roles/{role}/users/{user}
     */
    public function removeUser(Role $role, $userId)
    {
        $role->users()->detach($userId);

        return response()->json([
            'message' => 'Rol removido del usuario exitosamente'
        ], 200);
    }
}