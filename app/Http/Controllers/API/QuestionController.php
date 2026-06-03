<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class QuestionController extends Controller
{
 public function index(Request $request)
{
    $query = Question::with(['creator', 'options']);

    if ($request->type) {
        $query->ofType($request->type);
    }
    $perPage = $request->input('per_page', 20);

    return response()->json($query->latest()->paginate($perPage));
}

    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string',
            'explanation' => 'nullable|string',
            'question_type' => 'required|in:multiple_choice,essay,email,short_answer,listening,speaking,reading',
            'options' => 'required_if:question_type,multiple_choice|array',
            'options.*.content' => 'required_if:question_type,multiple_choice|string',
            'options.*.is_correct' => 'required_if:question_type,multiple_choice|boolean',
        ]);

        $data = $request->only([
            'title',
            'explanation',
            'question_type',
        ]);
        $data['created_by'] = Auth::id();

        $question = Question::create($data);

        // --- xử lý options ---
        if ($request->question_type === 'multiple_choice' && $request->options) {
            $options = collect($request->options)->map(function ($opt, $index) {
                return [
                    'content' => $opt['content'],
                    'is_correct' => $opt['is_correct'],
                    'order_index' => $index,
                ];
            });

            $question->options()->createMany($options);
        }

        return response()->json($question->load('options'), 201);
    }

    public function show(Question $question)
    {
        return response()->json($question->load('options'));
    }

    public function update(Request $request, Question $question)
    {
        $this->authorize('update', $question);

        $request->validate([
            'title' => 'sometimes|required|string',
            'explanation' => 'nullable|string',
            'question_type' => 'sometimes|required|in:multiple_choice,essay,email,short_answer,listening,speaking,reading',
            'options' => 'sometimes|required_if:question_type,multiple_choice|array',
            'options.*.id' => 'nullable|exists:question_options,id',
            'options.*.content' => 'required|string',
            'options.*.is_correct' => 'required|boolean',
        ]);

        $data = $request->only([
            'title',
            'explanation',
            'question_type',
        ]);

        $question->update($data);

        if ($request->filled('options')) {
            $question->options()->delete();

            foreach ($request->options as $index => $opt) {
                $question->options()->create([
                    'content' => $opt['content'],
                    'is_correct' => $opt['is_correct'],
                    'order_index' => $index,
                ]);
            }
        }

        return response()->json($question->load('options'));
    }

    public function destroy(Question $question)
    {
        $this->authorize('delete', $question);
        $question->delete();

        return response()->json(null, 204);
    }
}
