<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSetPart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AssignmentSetPartController extends Controller
{
    public function index($assignmentSetId)
    {
        $parts = AssignmentSetPart::where('assignment_set_id', $assignmentSetId)
                ->orderBy('order_index')
                ->get();

        return response()->json($parts);
    }

    public function store(Request $request)
    {
        $request->validate([
            'assignment_set_id' => 'required|exists:assignment_sets,id',
            'title' => 'nullable|string|max:255',
            'passage' => 'nullable|string',
            'audio_url' => 'nullable|string|max:255',
            'order_index' => 'integer',
        ]);

        $part = AssignmentSetPart::create($request->all());

        return response()->json($part, 201);
    }

    public function show(AssignmentSetPart $assignmentSetPart)
    {
        return response()->json($assignmentSetPart);
    }

    public function update(Request $request, AssignmentSetPart $assignmentSetPart)
    {
        $request->validate([
            'title' => 'nullable|string|max:255',
            'passage' => 'nullable|string',
            'audio_url' => 'nullable|string|max:255',
            'order_index' => 'integer',
        ]);

        $assignmentSetPart->update($request->all());

        return response()->json($assignmentSetPart);
    }

    public function destroy(AssignmentSetPart $assignmentSetPart)
    {
        $assignmentSetPart->delete();
        return response()->json(null, 204);
    }
}
