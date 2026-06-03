<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\Lesson;
use Illuminate\Http\Request;
use App\Models\Student;
use App\Models\StudentAssignmentSubmission;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use App\Models\StudentAssignmentAnswer;

class AssignmentController extends Controller
{
    public function index()
    {
        return Assignment::with(['lesson', 'assignmentSet'])->get();
    }

    public function store(Request $request)
    {
        $request->validate([
            'lesson_id' => 'required|exists:lessons,id',
            'assignment_set_id' => 'required|exists:assignment_sets,id',
            'deadline' => 'nullable|date',
        ]);

        $assignment = Assignment::create($request->all());

        return response()->json($assignment->load(['lesson', 'assignmentSet']), 201);
    }

    public function show(Assignment $assignment)
    {
        $assignment->load([
            'assignmentSet.creator',

            'assignmentSet.questions' => function ($q) {
                $q->with(['options' => function ($o) {
                    $o->orderBy('order_index');
                }])->orderByPivot('order_index');
            },

            'assignmentSet.parts' => function ($p) {
                $p->orderBy('order_index')
                    ->with(['questions' => function ($q) {
                        $q->with(['options' => function ($o) {
                            $o->orderBy('order_index');
                        }])->orderBy('created_at');
                    }]);
            },
        ]);

        return response()->json([
            'assignment' => $assignment,
            'assignment_set' => $assignment->assignmentSet,
        ]);
    }

  public function update(Request $request, Assignment $assignment)
    {
        $hasSubmissions = StudentAssignmentSubmission::where('assignment_id', $assignment->id)
            ->exists(); 
        if ($hasSubmissions) {
            return response()->json([
                'message' => 'Cannot modify assignment with existing submissions',
                'error_code' => 'ASSIGNMENT_IN_USE'
            ], 403);
        }

        $validatedData = $request->validate([
            'deadline' => 'sometimes|nullable|date',
            'duration_minutes' => 'sometimes|nullable|integer|min:0',
        ]);

        $assignment->update($validatedData);

        return response()->json([
            'message' => 'Update success', 
        ]);
    }

    public function destroy(Assignment $assignment)
    {
        $assignment->delete();
        return response()->json(null, 204);
    }
    public function attach(Request $request, Lesson $lesson)
    {
        $data = $request->validate([
            'assignment_set_id' => 'required|integer|exists:assignment_sets,id',
            'deadline' => 'nullable|date',
            'duration_minutes' => 'nullable|integer|min:1',
        ]);

        $exists = Assignment::where('lesson_id', $lesson->id)
            ->where('assignment_set_id', $data['assignment_set_id'])
            ->exists();

        if ($exists) {
            return response()->json([
                'message' => 'Assignment set has already been attached to this lesson'
            ], 409);
        }

        $assignment = Assignment::create([
            'lesson_id' => $lesson->id,
            'assignment_set_id' => $data['assignment_set_id'],
            'deadline' => $data['deadline'] ?? null,
            'duration_minutes' => $data['duration_minutes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Assignment attached successfully',
            'assignment' => $assignment,
        ], 201);
    }
    public function getByLesson(Lesson $lesson)
    {
        $assignments = Assignment::where('lesson_id', $lesson->id)
            ->with(['assignmentSet', 'assignmentSet.questions', 'assignmentSet.parts.questions'])
            ->get();

        return response()->json($assignments);
    }

    public function getStudentsProgressByAssignment(Assignment $assignment)
    {
        $lesson = $assignment->lesson;
        if (!$lesson) {
            return response()->json(['error' => 'Lesson not found'], 404);
        }

        $class = $lesson->class;
        if (!$class) {
            return response()->json(['error' => 'Class not found'], 404);
        }

        $students = $class->enrollments->map(fn($enroll) => $enroll->student);

        $submissions = StudentAssignmentSubmission::where('assignment_id', $assignment->id)
            ->get()
            ->keyBy('student_id');

        $result = $students->map(function ($student) use ($assignment, $submissions) {
            $submission = $submissions->get($student->id);

            if (!$submission) {
                return [
                    'id' => $student->id,
                    'name' => $student->full_name,
                    'status' => 'in_progress',
                    'email' => $student->user?->email,
                    'submittedDate' => null,
                    'upDateAt' => null,
                    'isLate' => false,
                    'isTimed' => $assignment->isTimed(),
                ];
            }

            return [
                'id' => $student->id,
                'name' => $student->full_name,
                'email' => $student->user?->email,
                'status' => $submission->status,
                'submittedDate' => $submission->submitted_at?->format('h:i A, d/m/Y'),
                'upDateAt' => $submission->updated_at?->format('h:i A, d/m/Y'),
                'isLate' => $submission->is_late,
                'isTimed' => $assignment->isTimed(),
                'submissionId' => $submission->id,
            ];
        });

        return response()->json($result);
    }

    public function getSubmissionForGrading(StudentAssignmentSubmission $submission)
    {
        $teacher = auth()->user()->teacher;
        if (!$teacher) {
            return response()->json([
                'message' => 'User is not a teacher'
            ], 403);
        }

        $submission->load([
            'assignment.assignmentSet.parts.questions.options',
            'assignment.assignmentSet.questions.options',
            'answers.question',
        ]);

        $assignmentSet = $submission->assignment->assignmentSet;

        return response()->json([
            'submission_id'  => $submission->id,
            'status'         => $submission->status,
            'assignment_set' => $assignmentSet,
            'submission'     => $submission,
        ]);
    }

    public function saveFeedback(Request $request, StudentAssignmentSubmission $submission)
    {
        $teacher = Auth::user()->teacher;
        if (!$teacher) {
            return response()->json([
                'message' => 'User is not a teacher'
            ], 403);
        }

        $request->validate([
            'answers' => 'required|array',
            'answers.*.question_id' => 'required|integer',
            'answers.*.feedback' => 'nullable|string',
        ]);

        DB::transaction(function () use ($request, $submission) {
            foreach ($request->answers as $item) {
                StudentAssignmentAnswer::where('submission_id', $submission->id)
                    ->where('question_id', $item['question_id'])
                    ->update([
                        'feedback' => $item['feedback'],
                        'graded_by' => Auth::id(),
                    ]);
            }

            $submission->update([
                'status' => 'graded',
                'graded_at' => now(),
            ]);
        });

        return response()->json([
            'message' => 'Lưu feedback thành công',
        ]);
    }
}
