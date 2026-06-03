<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSetPartQuestion;
use Illuminate\Http\Request;

class AssignmentSetPartQuestionController extends Controller
{
    /**
     * Lấy tất cả câu hỏi trong một Part
     */
    public function index($partId)
    {
        $items = AssignmentSetPartQuestion::where('assignment_set_part_id', $partId)
                    ->with('question')
                    ->orderBy('order_index')
                    ->get();

        return response()->json($items);
    }

    /**
     * Thêm một câu hỏi vào Part
     */
    public function store(Request $request)
    {
        $request->validate([
            'assignment_set_part_id' => 'required|exists:assignment_set_parts,id',
            'question_id' => 'required|exists:questions,id',
            'order_index' => 'nullable|integer',
        ]);

        // Auto order nếu không truyền vào
        if ($request->order_index === null) {
            $max = AssignmentSetPartQuestion::where('assignment_set_part_id', $request->assignment_set_part_id)
                        ->max('order_index');
            $request->merge(['order_index' => ($max !== null ? $max + 1 : 0)]);
        }

        $item = AssignmentSetPartQuestion::create($request->all());

        return response()->json($item->load('question'), 201);
    }

    /**
     * Lấy chi tiết 1 dòng liên kết
     */
    public function show(AssignmentSetPartQuestion $assignmentSetPartQuestion)
    {
        return response()->json($assignmentSetPartQuestion->load('question'));
    }

    /**
     * Cập nhật câu hỏi trong Part (chủ yếu là order)
     */
    public function update(Request $request, AssignmentSetPartQuestion $assignmentSetPartQuestion)
    {
        $request->validate([
            'order_index' => 'nullable|integer',
        ]);

        $assignmentSetPartQuestion->update($request->only(['order_index']));

        return response()->json($assignmentSetPartQuestion);
    }

    /**
     * Xóa câu hỏi khỏi Part
     */
    public function destroy(AssignmentSetPartQuestion $assignmentSetPartQuestion)
    {
        $assignmentSetPartQuestion->delete();
        return response()->json(null, 204);
    }
}
