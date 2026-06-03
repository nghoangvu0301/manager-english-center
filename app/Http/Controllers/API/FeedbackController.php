<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class FeedbackController extends Controller
{
    public function index()
    {
        $feedbacks = Feedback::with('enrollment')->paginate(10);
        return response()->json( $feedbacks, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'enrollment_id' => 'required|exists:enrollments,id',
            'rating' => 'nullable|integer|between:1,5',
            'comment' => 'nullable|string',
            'submitted_at' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json( $validator->errors(), 422);
        }

        $feedback = Feedback::create($request->all());
        return response()->json( $feedback->load('enrollment'), 201);
    }

    public function show(Feedback $feedback)
    {
        return response()->json( $feedback->load('enrollment'), 200);
    }

    public function update(Request $request, Feedback $feedback)
    {
        $validator = Validator::make($request->all(), [
            'enrollment_id' => 'required|exists:enrollments,id',
            'rating' => 'nullable|integer|between:1,5',
            'comment' => 'nullable|string',
            'submitted_at' => 'required|date',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $feedback->update($request->all());
        return response()->json($feedback->load('enrollment'), 200);
    }

    public function destroy(Feedback $feedback)
    {
        $feedback->delete();
        return response()->json(null, 204);
    }
}