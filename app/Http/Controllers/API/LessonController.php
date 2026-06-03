<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Lesson;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Database\QueryException;

class LessonController extends Controller
{
    public function index()
    {
        $lessons = Lesson::with(['class', 'assignments', 'lessonMaterials'])
            ->orderBy('class_id')
            ->orderBy('lesson_number')
            ->get();

        return response()->json($lessons, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'class_id' => 'required|exists:classes,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'lesson_date' => 'nullable|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'lesson_number' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            $lesson = Lesson::create([
                'class_id' => $request->class_id,
                'title' => $request->title,
                'description' => $request->description,
                'lesson_date' => $request->lesson_date,
                'start_time' => $request->start_time,
                'end_time' => $request->end_time,
                'lesson_number' => $request->lesson_number, 
                'is_published' => false,
                'is_visible' => false,
            ]);

            return response()->json($lesson->load(['class']), 201);
        } catch (QueryException $e) {
            if ($e->getCode() == 23000) { 
                return response()->json([
                    'message' => 'Số thứ tự bài học đã tồn tại trong lớp này.'
                ], 422);
            }
            throw $e;
        }
    }

    public function show($id)
    {
        $lesson = Lesson::with(['class', 'assignments', 'lessonMaterials'])->findOrFail($id);
        return response()->json($lesson, 200);
    }

    public function update(Request $request, $id)
    {
        $lesson = Lesson::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'class_id' => 'sometimes|required|exists:classes,id',
            'title' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'lesson_date' => 'nullable|date',
            'start_time' => 'nullable|date_format:H:i',
            'end_time' => 'nullable|date_format:H:i|after:start_time',
            'lesson_number' => 'nullable|integer|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $newClassId = $request->class_id ?? $lesson->class_id;

        // Kiểm tra trùng lesson_number trong class mới
        if ($request->has('lesson_number')) {
            $exists = Lesson::where('class_id', $newClassId)
                ->where('lesson_number', $request->lesson_number)
                ->where('id', '!=', $lesson->id)
                ->exists();

            if ($exists) {
                return response()->json([
                    'message' => 'Số thứ tự bài học đã tồn tại trong lớp này.'
                ], 422);
            }
        }

        try {
            if ($lesson->is_published) {
                // Chỉ cho phép sửa nội dung cơ bản
                $lesson->update([
                    'title' => $request->title ?? $lesson->title,
                    'description' => $request->description,
                    'lesson_date' => $request->lesson_date,
                    'start_time' => $request->start_time,
                    'end_time' => $request->end_time,
                    'last_edited_by' => auth()->id(),
                ]);
            } else {
                // Chưa publish → cho phép đổi cả class_id và lesson_number
                $data = $request->only([
                    'class_id', 'title', 'description',
                    'lesson_date', 'start_time', 'end_time', 'lesson_number'
                ]);
                $data['last_edited_by'] = auth()->id();

                $lesson->update($data);
            }

            return response()->json([
                'message' => 'Cập nhật thành công.',
                'data' => $lesson->load('class')
            ], 200);
        } catch (QueryException $e) {
            if ($e->getCode() == 23000) {
                return response()->json([
                    'message' => 'Số thứ tự bài học đã tồn tại trong lớp này.'
                ], 422);
            }
            throw $e;
        }
    }

    public function destroy($id)
    {
        $lesson = Lesson::findOrFail($id);

        if ($lesson->is_published) {
            return response()->json([
                'message' => 'Bài học đã được đăng, không thể xóa. Hãy ẩn nếu muốn ngừng hiển thị.'
            ], 403);
        }

        $lesson->delete();

        return response()->json(['message' => 'Bài học đã được xóa thành công.'], 200);
    }

    public function publish($id)
    {
        $lesson = Lesson::findOrFail($id);

        // Tự động gán lesson_number nếu chưa có
        if (is_null($lesson->lesson_number)) {
            $lesson->lesson_number = Lesson::getNextLessonNumber($lesson->class_id);
            $lesson->save();
        }

        // Kiểm tra bài trước đó đã publish chưa
        if ($lesson->lesson_number > 1) {
            $previous = Lesson::where('class_id', $lesson->class_id)
                ->where('lesson_number', $lesson->lesson_number - 1)
                ->first();

            if ($previous && !$previous->is_published) {
                return response()->json([
                    'message' => 'Không thể đăng bài học này vì bài học trước đó (buổi ' . ($lesson->lesson_number - 1) . ') chưa được đăng.'
                ], 403);
            }
        }

        $lesson->update([
            'is_published' => true,
            'is_visible' => true,
            'last_published_at' => now(),
        ]);

        return response()->json([
            'message' => 'Bài học đã được đăng thành công.',
            'data' => $lesson->load('class')
        ], 200);
    }

    public function toggleVisibility($id)
    {
        $lesson = Lesson::findOrFail($id);

        $lesson->update([
            'is_visible' => !$lesson->is_visible
        ]);

        return response()->json([
            'message' => $lesson->is_visible
                ? 'Bài học đã được hiển thị lại.'
                : 'Bài học đã được ẩn tạm thời.',
            'is_visible' => $lesson->is_visible
        ], 200);
    }
}