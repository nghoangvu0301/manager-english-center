<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ClassModel;
use App\Models\ClassSchedule;
use App\Http\Requests\ClassRequest; 
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class ClassController extends Controller
{
    /**
     * Lấy danh sách lớp học (có phân trang và tìm kiếm)
     */
    public function index(Request $request)
    {
        $query = ClassModel::with([ 'course', 'teacher' ]);

        $query->withCount(['enrollments' => function ($q) {
            $q->where('status', 'enrolled');
        }]);

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhereHas('course', function ($subQ) use ($search) {
                        $subQ->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('teacher', function ($subQ) use ($search) {
                        $subQ->where('full_name', 'like', "%{$search}%");
                    });
            });
        }

        $query->latest();
        $perPage = $request->input('per_page', 10);
        return response()->json($query->paginate($perPage), 200);
    }

    /**
     * Tạo lớp học mới
     */
    public function store(ClassRequest $request)  // ← ĐỔI TỪ Request thành ClassRequest
    {
        // Validation đã được ClassRequest xử lý tự động

        // Kiểm tra trùng lịch
        foreach ($request->schedules as $index => $newSched) {
            $conflict = ClassSchedule::whereHas('class', function ($q) use ($request) {
                $q->where('start_date', '<=', $request->end_date)
                    ->where('end_date', '>=', $request->start_date);
            })
                ->where('day_of_week', $newSched['day_of_week'])
                ->where(function ($q) use ($newSched) {
                    $q->where('time_start', '<', $newSched['time_end'])
                        ->where('time_end', '>', $newSched['time_start']);
                })
                ->where(function ($q) use ($newSched, $request) {
                    $q->where('room_id', $newSched['room_id']);
                    if ($request->teacher_id) {
                        $q->orWhereHas('class', function ($subQ) use ($request) {
                            $subQ->where('teacher_id', $request->teacher_id);
                        });
                    }
                })
                ->with(['class', 'room'])
                ->first();

            if ($conflict) {
                $errorMsg = "Trùng: ";
                if ($conflict->room_id == $newSched['room_id']) {
                    $errorMsg .= "Phòng {$conflict->room->name} đã có lớp '{$conflict->class->name}'";
                } else {
                    $errorMsg .= "Giáo viên đang dạy lớp '{$conflict->class->name}'";
                }
                $errorMsg .= " ({$conflict->time_start} - {$conflict->time_end}).";

                return response()->json(['message' => $errorMsg, 'errors' => ['conflict' => [$errorMsg]]], 422);
            }
        }

        try {
            $result = DB::transaction(function () use ($request) {
                $class = ClassModel::create([
                    'course_id'    => $request->course_id,
                    'name'         => $request->name,
                    'teacher_id'   => $request->teacher_id,
                    'start_date'   => $request->start_date,
                    'end_date'     => $request->end_date,
                    'max_students' => $request->max_students ?? 30,
                ]);

                foreach ($request->schedules as $sched) {
                    $class->schedules()->create([
                        'day_of_week' => $sched['day_of_week'],
                        'time_start'  => $sched['time_start'],
                        'time_end'    => $sched['time_end'],
                        'room_id'     => $sched['room_id'],
                    ]);
                }
                return $class;
            });

            return response()->json($result->load(['course', 'teacher', 'schedules.room']), 201);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Lỗi hệ thống: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Xem chi tiết một lớp học
     */
    public function show(ClassModel $class)
    {
        $class->load(['course', 'teacher', 'schedules.room', 'enrollments.student.user']);
        return response()->json($class, 200);
    }

    /**
     * Cập nhật thông tin lớp học
     */
    public function update(ClassRequest $request, ClassModel $class)  // ← ĐỔI TỪ Request thành ClassRequest
    {
        // Validation đã được ClassRequest xử lý tự động

        // Kiểm tra trùng lịch (Update)
        foreach ($request->schedules as $index => $newSched) {
            $conflictQuery = ClassSchedule::whereHas('class', function ($q) use ($request, $class) {
                $q->where('id', '!=', $class->id)
                    ->where('start_date', '<=', $request->end_date)
                    ->where('end_date', '>=', $request->start_date);
            })
                ->where('day_of_week', $newSched['day_of_week'])
                ->where(function ($q) use ($newSched) {
                    $q->where('time_start', '<', $newSched['time_end'])
                        ->where('time_end', '>', $newSched['time_start']);
                })
                ->where(function ($q) use ($newSched, $request) {
                    $q->where('room_id', $newSched['room_id']);
                    if ($request->teacher_id) {
                        $q->orWhereHas('class', function ($subQ) use ($request) {
                            $subQ->where('teacher_id', $request->teacher_id);
                        });
                    }
                });

            $conflict = $conflictQuery->with(['class', 'room'])->first();

            if ($conflict) {
                $errorMsg = "Trùng: ";
                if ($conflict->room_id == $newSched['room_id']) {
                    $errorMsg .= "Phòng {$conflict->room->name} đã xếp cho lớp '{$conflict->class->name}'";
                } else {
                    $errorMsg .= "Giáo viên đã có lớp '{$conflict->class->name}'";
                }
                $errorMsg .= " ({$conflict->time_start} - {$conflict->time_end}).";

                return response()->json(['message' => $errorMsg, 'errors' => ['conflict' => [$errorMsg]]], 422);
            }
        }

        try {
            DB::transaction(function () use ($request, $class) {
                // Update Class Info
                $class->update([
                    'course_id'    => $request->course_id,
                    'name'         => $request->name,
                    'teacher_id'   => $request->teacher_id,
                    'start_date'   => $request->start_date,
                    'end_date'     => $request->end_date,
                    'max_students' => $request->max_students,
                ]);

                // Sync Schedules
                $receivedIds = collect($request->schedules)->pluck('id')->filter()->toArray();

                // 1. Delete removed schedules
                $class->schedules()->whereNotIn('id', $receivedIds)->delete();

                // 2. Update or Create
                foreach ($request->schedules as $sched) {
                    if (isset($sched['id']) && $sched['id']) {
                        ClassSchedule::where('id', $sched['id'])->update([
                            'day_of_week' => $sched['day_of_week'],
                            'time_start'  => $sched['time_start'],
                            'time_end'    => $sched['time_end'],
                            'room_id'     => $sched['room_id'],
                        ]);
                    } else {
                        $class->schedules()->create([
                            'day_of_week' => $sched['day_of_week'],
                            'time_start'  => $sched['time_start'],
                            'time_end'    => $sched['time_end'],
                            'room_id'     => $sched['room_id'],
                        ]);
                    }
                }
            });

            return response()->json($class->load(['course', 'room', 'teacher', 'schedules.room']), 200);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Lỗi hệ thống: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Xóa lớp học
     */
    public function destroy(ClassModel $class)
    {
        $class->delete();
        return response()->json(null, 204);
    }
}
