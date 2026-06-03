<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = Employee::with('user')->paginate(10);
        return response()->json($employees, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:20|unique:users,phone',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $employee = DB::transaction(function () use ($request) {

                $password = Str::random(10);

                // Tạo user
                $user = User::create([
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'password' => Hash::make($password),
                    'status' => 1,
                ]);

                // Tạo employee
                $employee = Employee::create([
                    'user_id' => $user->id,
                    'full_name' => $request->full_name,
                ]);

                return $employee;
            });

            return response()->json([
                'message' => 'Tạo nhân viên thành công!',
                'employee' => $employee->load('user'),
            ], 201);

        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }

    public function show(Employee $employee)
    {
        return response()->json($employee->load('user'), 200);
    }

    public function update(Request $request, Employee $employee)
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $employee->user_id,
            'phone' => 'required|string|max:20|unique:users,phone', $employee->user_id,
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        DB::transaction(function () use ($request, $employee) {

            // Update user
            $employee->user->update([
                'email' => $request->email,
                'phone' => $request->phone,
            ]);

            // Update employee
            $employee->update([
                'full_name' => $request->full_name,
            ]);
        });

        return response()->json($employee->load('user'), 200);
    }

    public function destroy(Employee $employee)
    {
        DB::transaction(function () use ($employee) {

            $user = $employee->user;
            $timestamp = now()->format('YmdHis');

            // Đổi email & phone trước khi soft delete
            $user->email = "deleted_{$timestamp}_" . $user->email;
            $user->phone = "deleted_{$timestamp}_" . $user->phone;
            $user->save();

            // Soft delete user & employee
            $employee->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'Đã xoá nhân viên thành công (soft delete).'
        ], 200);
    }
}
