<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;
use App\Models\Enrollment;
use App\Models\ClassModel;
use Illuminate\Support\Facades\Mail;
use App\Mail\AccountCreated;
use Illuminate\Support\Facades\Log;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        // 1. Eager load
        $query = Student::with(['user', 'enrollments.class.course']);

        // 2. Tìm kiếm (Tên, Email, SĐT)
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

        // 3. Lọc theo Lớp
        if ($request->filled('class_id')) {
            $query->whereHas('enrollments', function ($q) use ($request) {
                $q->where('class_id', $request->class_id);
            });
        }

        // 4. Lọc theo Khóa học
        if ($request->filled('course_id')) {
            $query->whereHas('enrollments.class', function ($q) use ($request) {
                $q->where('course_id', $request->course_id);
            });
        }

        // 5. Lọc theo thời gian nhập học
        if ($request->filled('status') && $request->status !== 'all') {
            $today = now()->toDateString();

            switch ($request->status) {
                case 'active':
                    // Đang học: Có ít nhất 1 lớp đang diễn ra
                    $query->whereHas('enrollments.class', function ($q) use ($today) {
                        $q->whereDate('start_date', '<=', $today)
                            ->whereDate('end_date', '>=', $today);
                    });
                    break;

                case 'upcoming':
                    // Sắp học: Có lớp sắp mở (Start > Today)
                    $query->whereHas('enrollments.class', function ($q) use ($today) {
                        $q->whereDate('start_date', '>', $today);
                    });
                    break;

                case 'finished':
                    // Đã xong: Có lớp đã kết thúc VÀ không còn lớp nào đang học/sắp học
                    $query->whereHas('enrollments.class', function ($q) use ($today) {
                        $q->whereDate('end_date', '<', $today);
                    })->whereDoesntHave('enrollments.class', function ($q) use ($today) {
                        $q->whereDate('end_date', '>=', $today);
                    });
                    break;
            }
        }

        // 6. Sắp xếp & Phân trang
        $query->latest();
        $perPage = $request->input('per_page', 10);
        $students = $query->paginate($perPage);

        return response()->json($students, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'email'     => 'required|email|unique:users,email',
            'phone'     => 'required|string|max:20|unique:users,phone',
            'class_id'  => 'required|exists:classes,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $student = DB::transaction(function () use ($request) {
                $password = Str::random(10);
                $user = User::create([
                    'email'    => $request->email,
                    'phone'    => $request->phone,
                    'password' => Hash::make($password),
                    'status'   => 1,
                ]);
                $student = Student::create([
                    'user_id'   => $user->id,
                    'full_name' => $request->full_name,
                ]);
                Enrollment::create([
                    'student_id'     => $student->id,
                    'class_id'       => $request->class_id,
                    'enroll_date'    => now()->format('Y-m-d'),
                    'status'         => 'enrolled',
                    'payment_status' => 'pending',
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ]);

                // 4. Gửi email thông tin tài khoản
                try {
                    Mail::to($user->email)->send(new AccountCreated($student->full_name, $user->email, $password));
                } catch (\Exception $e) {
                    throw new \Exception('Không gửi được email tới địa chỉ này. Vui lòng kiểm tra lại.');
                }

                return $student;
            });
            return response()->json([
                'message' => 'Tạo học viên và ghi danh thành công!',
                'student' => $student->load(['user', 'enrollments.class']),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Có lỗi xảy ra: ' . $e->getMessage()], 500);
        }
    }

    public function show(Student $student)
    {
        return response()->json($student->load(['user', 'enrollments.class.course', 'invoices']), 200);
    }

    public function update(Request $request, Student $student)
    {
        $validator = Validator::make($request->all(), [
            'full_name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email,' . $student->user_id,
            'phone' => 'required|string|max:20|unique:users,phone,' . $student->user_id,
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::transaction(function () use ($request, $student) {
                $user = $student->user()->lockForUpdate()->first();

                $oldEmail = trim(strtolower($user->email));
                $newEmail = trim(strtolower($request->email));

                $isEmailChanged = $oldEmail !== $newEmail;

                $user->update([
                    'email' => $request->email, 
                    'phone' => $request->phone,
                ]);

                $student->update([
                    'full_name' => $request->full_name,
                ]);

                if ($isEmailChanged) {
                    $password = Str::random(10);

                    // Hash password
                    $user->update([
                        'password' => Hash::make($password)
                    ]);

                    try {
                        Mail::to($request->email)->send(new AccountCreated($student->full_name, $request->email, $password));

                        Log::info("Email sent successfully to {$request->email}"); // Log thành công
                    } catch (\Exception $e) {
                        Log::error("Mail Error: " . $e->getMessage()); // Log lỗi chi tiết
                        throw new \Exception('Không gửi được email tới địa chỉ mới: ' . $e->getMessage());
                    }
                } else {
                    Log::info("Email not changed, skipping mail sending.");
                }
            });

            return response()->json($student->load('user'), 200);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Cập nhật thất bại',
                'error' => $e->getMessage()
            ], 500);
        }
    }


    public function destroy(Student $student)
    {
        DB::transaction(function () use ($student) {
            $user = $student->user;
            $timestamp = now()->format('YmdHis');
            $user->email = "deleted_{$timestamp}_" . $user->email;
            $user->phone = "deleted_{$timestamp}_" . $user->phone;
            $user->save();
            $student->delete();
            $user->delete();
        });
        return response()->json(['message' => 'Đã xoá học viên thành công (soft delete).'], 200);
    }

    public function availableForClass($classId)
    {
        $class = ClassModel::findOrFail($classId);
        $courseId = $class->course_id;
        $availableStudents = Student::with('user')
            ->whereDoesntHave('enrollments', function ($q) use ($courseId) {
                $q->whereHas('class', function ($q2) use ($courseId) {
                    $q2->where('course_id', $courseId);
                });
            })
            ->get();
        return response()->json($availableStudents, 200);
    }
}
