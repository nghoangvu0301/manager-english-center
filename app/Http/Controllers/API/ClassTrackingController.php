<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\ClassTracking;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ClassTrackingController extends Controller
{
    public function index()
    {
        $trackings = ClassTracking::with(['class', 'teacher'])->paginate(10);
        return response()->json( $trackings, 200);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'class_id' => 'required|exists:classes,id',
            'teacher_id' => 'required|exists:teachers,id',
            'date' => 'required|date',
            'notes' => 'nullable|string',
            'attendance' => 'nullable|json',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $tracking = ClassTracking::create($request->all());
        return response()->json($tracking->load(['class', 'teacher']), 201);
    }

    public function show(ClassTracking $classTracking)
    {
        return response()->json($classTracking->load(['class', 'teacher']), 200);
    }

    public function update(Request $request, ClassTracking $classTracking)
    {
        $validator = Validator::make($request->all(), [
            'class_id' => 'required|exists:classes,id',
            'teacher_id' => 'required|exists:teachers,id',
            'date' => 'required|date',
            'notes' => 'nullable|string',
            'attendance' => 'nullable|json',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $classTracking->update($request->all());
        return response()->json( $classTracking->load(['class', 'teacher']), 200);
    }

    public function destroy(ClassTracking $classTracking)
    {
        $classTracking->delete();
        return response()->json(null, 204);
    }
}