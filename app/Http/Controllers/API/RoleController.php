<?php

namespace App\Http\Controllers\API;

use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use App\Models\User;
use App\Http\Controllers\Controller;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::with('permissions')->get();
        return response()->json($roles, 200);
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
            'permissions' => 'array'
        ]);

        $role = Role::create([
            'name' => $request->name,
            'guard_name' => 'api'
        ]);

        if ($request->has('permissions')) {
            $permissions = Permission::whereIn('id', $request->permissions)->get();
            $role->syncPermissions($permissions);
        }

        return response()->json($role->load('permissions'), 201);
    }

    public function update(Request $request, $id)
    {
        $role = Role::findOrFail($id);

        $request->validate([
            'name' => 'required|unique:roles,name,' . $id,
            'permissions' => 'array'
        ]);

        $role->update([
            'name' => $request->name
        ]);

        if ($request->has('permissions')) {
            $permissions = Permission::whereIn('id', $request->permissions)->get();
            $role->syncPermissions($permissions);
        } else {
            $role->syncPermissions([]);
        }

        return response()->json($role->load('permissions'), 200);
    }


    public function destroy($id)
    {
        $role = Role::findOrFail($id);

        $usersWithRole = User::role($role->name)->get();
        foreach ($usersWithRole as $user) {
            $user->removeRole($role);
        }

        $role->permissions()->detach();

        $role->delete();

        return response()->json(['message' => 'Role deleted successfully']);
    }

    public function updateUserRoles(Request $request, $userId)
    {
        $request->validate(['roles' => 'array']);
        $user = User::findOrFail($userId);

        $user->syncRoles($request->roles ?? []);

        return response()->json(['message' => 'Roles updated successfully'], 200);
    }
}
