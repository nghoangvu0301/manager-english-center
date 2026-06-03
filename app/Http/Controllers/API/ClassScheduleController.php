<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ClassScheduleController extends Controller
{
    // public function index()
    // {
    //     $schedules = ClassSchedule::with(['class', 'room'])->paginate(10);
    //     return response()->json( $schedules, 200);
    // }

    public function index(Request $request)
    {
        $query = ClassSchedule::with(['class.teacher', 'class.course', 'room']);
        if ($request->has('teacher_id')) {
            $query->whereHas('class', function ($q) use ($request) {
                $q->where('teacher_id', $request->teacher_id);
            });
        }

        if ($request->has('room_id')) {
            $query->where('room_id', $request->room_id);
        }

        $schedules = $query->get();

        return response()->json($schedules, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'class_id' => 'required|exists:classes,id',
            'day_of_week' => 'required|in:Thứ 2,Thứ 3,Thứ 4,Thứ 5,Thứ 6,Thứ 7,Chủ nhật',
            'time_start' => 'required|date_format:H:i:s',
            'time_end' => 'required|date_format:H:i:s|after:time_start',
            'room_id' => 'nullable|exists:rooms,id',
            'note' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $schedule = ClassSchedule::create($request->all());
        return response()->json($schedule->load(['class', 'room']), 201);
    }

    public function show(ClassSchedule $classSchedule)
    {
        return response()->json($classSchedule->load(['class', 'room']), 200);
    }

    public function update(Request $request, ClassSchedule $classSchedule)
    {
        // 1. Validate dữ liệu
        $validator = Validator::make($request->all(), [
            'day_of_week' => 'required|in:Thứ 2,Thứ 3,Thứ 4,Thứ 5,Thứ 6,Thứ 7,Chủ nhật',
            'time_start'  => 'required|date_format:H:i', 
            'time_end'    => 'required|date_format:H:i|after:time_start',
            'room_id'     => 'required|exists:rooms,id',
            'note'        => 'nullable|string',
        ], [
            'time_end.after' => 'Giờ kết thúc phải sau giờ bắt đầu.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // 2. RÀ SOÁT TRÙNG LỊCH (CONFLICT CHECK)

        // Lấy thông tin lớp học hiện tại để biết ngày bắt đầu/kết thúc và giáo viên
        $currentClass = $classSchedule->class;

        $conflict = ClassSchedule::where('id', '!=', $classSchedule->id) // QUAN TRỌNG: Tránh check trùng với chính nó
            ->whereHas('class', function ($q) use ($currentClass) {
                // Check giao nhau về ngày tháng (Date Overlap)
                $q->where('start_date', '<=', $currentClass->end_date)
                    ->where('end_date', '>=', $currentClass->start_date);
            })
            ->where('day_of_week', $request->day_of_week) // Cùng thứ
            ->where(function ($q) use ($request) {
                // Check giao nhau về giờ (Time Overlap)
                $q->where('time_start', '<', $request->time_end)
                    ->where('time_end', '>', $request->time_start);
            })
            ->where(function ($q) use ($request, $currentClass) {
                // Check trùng PHÒNG hoặc trùng GIÁO VIÊN
                $q->where('room_id', $request->room_id)
                    ->orWhereHas('class', function ($subQ) use ($currentClass) {
                        if ($currentClass->teacher_id) {
                            $subQ->where('teacher_id', $currentClass->teacher_id);
                        }
                    });
            })
            ->with(['class', 'room'])
            ->first();

        // 3. Nếu trùng -> Báo lỗi
        if ($conflict) {
            $msg = "Trùng: ";
            if ($conflict->room_id == $request->room_id) {
                $msg .= "Phòng {$conflict->room->name} đã có lớp '{$conflict->class->name}' học.";
            } else {
                $msg .= "Giáo viên đã có lịch dạy lớp '{$conflict->class->name}'.";
            }
            $msg .= " (" . substr($conflict->time_start, 0, 5) . " - " . substr($conflict->time_end, 0, 5) . ")";

            return response()->json([
                'message' => $msg,
                'errors' => ['conflict' => [$msg]]
            ], 422);
        }

        // 4. Nếu ổn -> Cập nhật
        $classSchedule->update($request->only([
            'day_of_week',
            'time_start',
            'time_end',
            'room_id',
            'note'
        ]));

        return response()->json([
            'message' => 'Cập nhật thành công!',
            'data' => $classSchedule->load(['class', 'room'])
        ], 200);
    }
    public function destroy(ClassSchedule $classSchedule)
    {
        $classSchedule->delete();
        return response()->json(null, 204);
    }
}
