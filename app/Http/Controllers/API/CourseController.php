<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Course;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CourseController extends Controller
{
    public function index(Request $request)
    {
        // 1. Khởi tạo query
        $query = Course::query();

        // 2. Load count để đếm số lớp học đang mở của khóa này (Tối ưu hiệu năng)
        $query->withCount('classes');

        // 3. Xử lý Tìm kiếm (Search)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // 4. Sắp xếp mới nhất
        $query->latest();

        // 5. Phân trang linh động
        $perPage = $request->input('per_page', 10);
        $allowedPageSizes = [5, 10, 15, 20, 50];
        if (!is_numeric($perPage) || !in_array((int)$perPage, $allowedPageSizes)) {
            $perPage = 10;
        }

        $courses = $query->paginate($perPage);

        return response()->json($courses, 200);
    }


    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:courses',
            'description' => 'nullable|string',
            'fee' => 'required|integer|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'type' => 'required|in:offline,online',
            'status' => 'in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $course = Course::create($request->all());
        return response()->json($course, 201);
    }


    public function show(Course $course)
    {
        $course->load([
            'classes.teacher',
            'classes.schedules.room' 
        ]);
        return response()->json($course, 200);
    }

    public function update(Request $request, Course $course)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255|unique:courses,name,' . $course->id,
            'description' => 'nullable|string',
            'fee' => 'required|integer|min:0',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
            'type' => 'required|in:offline,online',
            'status' => 'in:active,inactive',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $course->update($request->all());
        return response()->json($course, 200);
    }

    public function destroy(Course $course)
    {
        $course->delete();
        return response()->json(null, 204);
    }
}
