<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSetQuestion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AssignmentSetQuestionController extends Controller
{
    public function index()
    {
        $assignmentSetQuestions = AssignmentSetQuestion::with(['assignmentSet', 'question'])->get();
        return response()->json($assignmentSetQuestions, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'assignment_set_id' => 'required|exists:assignment_sets,id',
            'question_id' => 'required|exists:questions,id',
            'order_index' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $assignmentSetQuestion = AssignmentSetQuestion::create($request->all());
        return response()->json($assignmentSetQuestion, 201);
    }

    public function show($id)
    {
        $assignmentSetQuestion = AssignmentSetQuestion::with(['assignmentSet', 'question'])->findOrFail($id);
        return response()->json($assignmentSetQuestion, 200);
    }

    public function update(Request $request, $id)
    {
        $assignmentSetQuestion = AssignmentSetQuestion::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'assignment_set_id' => 'required|exists:assignment_sets,id',
            'question_id' => 'required|exists:questions,id',
            'order_index' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $assignmentSetQuestion->update($request->all());
        return response()->json($assignmentSetQuestion, 200);
    }

    public function destroy($id)
    {
        $assignmentSetQuestion = AssignmentSetQuestion::findOrFail($id);
        $assignmentSetQuestion->delete();
        return response()->json(['message' => 'Assignment set question deleted'], 200);
    }
}