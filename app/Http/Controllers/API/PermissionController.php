<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Permission;
use App\Models\User;

class PermissionController extends Controller
{
    public function index()
    {
        $permissions = Permission::all();
        return response()->json( $permissions
        , 200);
    }

    public function store(Request $request)
    {
        $request->validate(['name' => 'required|unique:permissions']);
        $permission = Permission::create(['name' => $request->name]);
        return response()->json($permission, 201);
    }

    public function update(Request $request, $id)
    {
        $permission = Permission::findOrFail($id);
        $request->validate(['name' => 'required|unique:permissions,name,' . $id]);
        $permission->update(['name' => $request->name]);
        return response()->json($permission);
    }


    public function destroy($id)
    {
        $permission = Permission::findOrFail($id);
        $permission->delete();
        return response()->json(['message' => 'Permission deleted']);
    }

    // Gán permission cho user
    public function assignPermission(Request $request, $userId)
    {
        $request->validate(['permission' => 'required']);
        $user = User::findOrFail($userId);
        $user->syncPermissions([$request->permission]); 
        return response()->json(['message' => 'Permission assigned successfully']);
    }

    public function revokePermission(Request $request, $userId)
    {
        $request->validate(['permission' => 'required']);
        $user = User::findOrFail($userId);
        foreach ($request->permissions as $permission) {
            $user->removePermissionTo($permission); 
        }
        return response()->json(['message' => 'Permission revoked successfully']);
    }
}
