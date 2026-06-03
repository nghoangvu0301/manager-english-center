<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Mail\AccountCreated;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

class TeacherController extends Controller
{
    public function index(Request $request)
    {
        // 1. Khởi tạo Query & Tối ưu hóa việc lấy dữ liệu
        $query = Teacher::select('id', 'user_id', 'full_name', 'created_at', 'updated_at');

        $query->with(['user:id,email,phone,status']);

        // 2. Xử lý Tìm kiếm (Search)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($subQ) use ($search) {
                        $subQ->where('email', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        // 3. Lọc theo Lớp (Giáo viên đang dạy lớp này)
        if ($request->filled('class_id')) {
            $query->whereHas('classes', function ($q) use ($request) {
                $q->where('id', $request->class_id);
            });
        }

        // 4. Lọc theo Khóa học (Giáo viên dạy bất kỳ lớp nào thuộc khóa này)
        if ($request->filled('course_id')) {
            $query->whereHas('classes', function ($q) use ($request) {
                $q->where('course_id', $request->course_id);
            });
        }

        // ----------------------------------------

        // 5. Sắp xếp
        $query->latest();

        // 6. Xử lý Phân trang
        $perPage = $request->input('per_page', 10);
        $allowedPageSizes = [5, 10, 15, 20, 50];
        if (!is_numeric($perPage) || !in_array((int)$perPage, $allowedPageSizes)) {
            $perPage = 10;
        }

        $teachers = $query->paginate($perPage);

        return response()->json($teachers, 200);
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
            $teacher = DB::transaction(function () use ($request) {
                // 1️⃣ Random password
                $password = Str::random(10);

                // 2️⃣ Tạo User
                $user = User::create([
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'password' => Hash::make($password),
                    'status' => 1,
                ]);

                // 3️⃣ Tạo Teacher
                $teacher = Teacher::create([
                    'user_id' => $user->id,
                    'full_name' => $request->full_name,
                ]);

                // 4️⃣ Gửi email thông báo tài khoản
                try {
                    Mail::to($user->email)->send(new AccountCreated($teacher->full_name, $user->email, $password));
                } catch (\Exception $e) {
                    throw new \Exception('Không gửi được email tới địa chỉ này. Vui lòng kiểm tra lại.');
                }

                return $teacher;
            });

            return response()->json([
                'message' => 'Tạo giáo viên thành công. Email đã được gửi!',
                'teacher' => $teacher->load('user')
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage()
            ], 400);
        }
    }

    // public function show(Teacher $teacher)
    // {
    //     return response()->json($teacher->load(['user', 'classes', 'trackings']), 200);
    // }

    public function show(Teacher $teacher)
    {
        $teacher->load([
            'user',
            'classes.room',
            'classes.course',
            'classes.schedules.room',
            'trackings'
        ]);

        return response()->json($teacher, 200);
    }

    public function update(Request $request, Teacher $teacher)
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $teacher->user_id,
            'phone' => 'required|string|max:20|unique:users,phone,' . $teacher->user_id,
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::transaction(function () use ($request, $teacher) {
                $user = $teacher->user;

                $isEmailChanged = $request->email !== $user->email;

                $user->update([
                    'email' => $request->email,
                    'phone' => $request->phone,
                ]);

                $teacher->update([
                    'full_name' => $request->full_name,
                ]);

                if ($isEmailChanged) {
                    $password = Str::random(10);
                    $user->update([
                        'password' => Hash::make($password)
                    ]);
                    try {
                        Mail::to($request->email)->send(new AccountCreated($teacher->full_name, $request->email, $password));
                    } catch (\Exception $e) {
                        throw new \Exception('Không gửi được email tới địa chỉ mới. Vui lòng kiểm tra lại địa chỉ email.');
                    }
                }
            });

            return response()->json($teacher->load('user'), 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Cập nhật thất bại',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function destroy(Teacher $teacher)
    {
        DB::transaction(function () use ($teacher) {

            $user = $teacher->user;
            $timestamp = now()->format('YmdHis');

            // Đổi email và phone để không bị trùng
            $user->email = "deleted_{$timestamp}_" . $user->email;
            $user->phone = "deleted_{$timestamp}_" . $user->phone;
            $user->save();

            // Soft delete teacher và user
            $teacher->delete();
            $user->delete();
        });

        return response()->json([
            'message' => 'Đã xoá giáo viên thành công (soft delete).'
        ], 200);
    }
}
