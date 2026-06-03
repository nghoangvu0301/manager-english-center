<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\ClassModel;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index()
    {
        // Lấy danh sách user chưa bị xóa mềm (Laravel tự động lọc where deleted_at is null)
        $users = User::with('roles')->paginate(100);
        return response()->json($users, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:users,email,',
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string|max:20',
            'status' => 'in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $request->merge(['password_hash' => Hash::make($request->password_hash)]);
        $user = User::create($request->all());
        return response()->json($user, 201);
    }

    public function show(User $user)
    {
        return response()->json($user->load(['student', 'teacher', 'notifications']), 200);
    }

    public function update(Request $request, User $user)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|unique:users,email,' . $user->id,
            'password' => 'nullable|string|min:8',
            'phone' => 'nullable|string|max:20',
            'status' => 'in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->has('password_hash')) {
            $request->merge(['password_hash' => Hash::make($request->password_hash)]);
        }

        $user->update($request->all());
        return response()->json($user, 200);
    }

    // ---  DESTROY XÓA MỀM ---
    public function destroy(User $user)
    {
        try {
            DB::transaction(function () use ($user) {
                $timestamp = now()->format('YmdHis');

                $user->email = "deleted_{$timestamp}_" . $user->email;
                if ($user->phone) {
                    $user->phone = "deleted_{$timestamp}_" . $user->phone;
                }

                $user->save();

                $user->delete();
            });

            return response()->json(['message' => 'Xóa người dùng thành công'], 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Lỗi khi xóa người dùng: ' . $e->getMessage()], 500);
        }
    }
    // ------------------------------------------

    public function mePermissions(Request $request)
    {
        $user = $request->user();
        return response()->json([
            'permissions' => $user->getAllPermissions()->pluck('name')
        ]);
    }

    public function myClassesForTeacher(Request $request)
    {
        $user = $request->user();

        $classes = ClassModel::whereHas('teacher', function ($q) use ($user) {
            $q->where('user_id', $user->id);
        })
            ->with([
                'course',
                'room',
                'teacher',
                'schedules',
                'lessons' => function ($q) {
                    $q->orderBy('lesson_number')
                        ->with([
                            'assignments.assignmentSet.questions.options',
                            'lessonMaterials'
                        ]);
                }
            ])
            ->paginate(100);

        return response()->json($classes, 200);
    }

    public function myClassForStudent(Request $request)
    {
        $user = $request->user();

        $student = $user->student;

        if (!$student) {
            return response()->json([
                'message' => 'User is not a student'
            ], 403);
        }

        $latestEnrollment = $student->enrollments()
            ->where('status', 'enrolled')
            ->orderByDesc('enroll_date')
            ->with([
                'class.course',
                'class.room',
                'class.teacher',
                'class.schedules',
                'class.lessons' => function ($q) use ($student) {
                    $q->orderBy('lesson_number')
                        ->with([
                            'lessonMaterials',
                            'assignments' => function ($q) use ($student) {
                                $q->with('assignmentSet')
                                    ->select('assignments.*')
                                    ->selectSub(function ($sub) use ($student) {
                                        $sub->from('student_assignment_submissions')
                                            ->select('status')
                                            ->whereColumn('assignment_id', 'assignments.id')
                                            ->where('student_id', $student->id)
                                            ->orderByDesc('id')
                                            ->limit(1);
                                    }, 'submission_status');
                            }
                        ]);
                }

            ])
            ->first();

        if (!$latestEnrollment) {
            return response()->json(null, 200);
        }

        return response()->json(
            $latestEnrollment->class,
            200
        );
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'reset_token' => 'required',
            'password' => 'required|min:8',
        ]);

        $cachedToken = Redis::get("reset_token:{$request->email}");

        if (!$cachedToken || $cachedToken !== $request->reset_token) {
            return response()->json(['message' => 'Token không hợp lệ hoặc đã hết hạn'], 400);
        }

        $user = User::where('email', $request->email)->first();
        $user->update([
            'password' => Hash::make($request->password),
        ]);

        // Xóa token
        Redis::del("reset_token:{$request->email}");

        return response()->json(['message' => 'Đổi mật khẩu thành công'], 200);
    }
}
