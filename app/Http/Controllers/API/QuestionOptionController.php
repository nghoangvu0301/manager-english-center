<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\QuestionOption;
use Illuminate\Http\Request;

class QuestionOptionController extends Controller
{
    public function store(Request $request, $questionId)
    {
        $request->validate([
            'content' => 'required|string',
            'is_correct' => 'required|boolean',
        ]);

        $option = QuestionOption::create([
            'question_id' => $questionId,
            'content' => $request->input('content'),
            'is_correct' => $request->input('is_correct'),
            'order_index' => QuestionOption::where('question_id', $questionId)->max('order_index') + 1,
        ]);

        return response()->json($option, 201);
    }

    public function update(Request $request, QuestionOption $option)
    {
        $request->validate([
            'content' => 'sometimes|required|string',
            'is_correct' => 'sometimes|required|boolean',
            'order_index' => 'sometimes|required|integer',
        ]);

        $option->update([
            'content' => $request->input('content', $option->content),
            'is_correct' => $request->input('is_correct', $option->is_correct),
            'order_index' => $request->input('order_index', $option->order_index),
        ]);

        return response()->json($option);
    }

    public function destroy(QuestionOption $option)
    {
        $option->delete();
        return response()->json(null, 204);
    }
}