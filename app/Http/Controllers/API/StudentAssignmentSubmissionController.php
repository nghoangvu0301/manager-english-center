<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\StudentAssignmentSubmission;
use App\Models\StudentAssignmentAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\Assignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\LocalUploadService;
use Illuminate\Support\Str;


class StudentAssignmentSubmissionController extends Controller
{
    protected $uploader;

    public function __construct(LocalUploadService $uploader)
    {
        $this->uploader = $uploader;
    }

    public function index()
    {
        $submissions = StudentAssignmentSubmission::where('student_id', Auth::id())
            ->with(['assignment.lesson', 'answers'])
            ->get();
        return response()->json($submissions);
    }

    public function start(Request $request, Assignment $assignment)
    {
        $student = $request->user()->student;

        if (!$student) {
            return response()->json([
                'message' => 'User is not a student'
            ], 403);
        }

        $submission = StudentAssignmentSubmission::where([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ])->first();

        if (
            $submission &&
            $submission->status === 'submitted' &&
            $assignment->isTimed()
        ) {
            return response()->json([
                'message' => 'Assignment has already been submitted',
                'submission' => $submission,
                'server_time' => now(),
            ], 409);
        }

        if (!$submission) {
            $submission = StudentAssignmentSubmission::create([
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'started_at' => now(),
                'status' => 'in_progress',
            ]);
        }

        return response()->json([
            'message' => 'Assignment started',
            'submission' => $submission,
            'assignment' => [
                'id' => $assignment->id,
                'duration_minutes' => $assignment->duration_minutes,
                'deadline' => $assignment->deadline,
            ],
            'server_time' => now(),
        ], 200);
    }

    public function submit(Request $request, Assignment $assignment)
    {
        $student = $request->user()->student;

        if (!$student) {
            return response()->json(['message' => 'User is not a student'], 403);
        }

        $request->validate([
            'answers' => 'sometimes|array',
            'answers.*.question_id' => 'required|exists:questions,id',
            'answers.*.selected_option_id' => 'sometimes|nullable|exists:question_options,id',
            'answers.*.answer_text' => 'nullable|string',
            'answers.*.file' => 'nullable|file|max:64000',
        ]);

        DB::beginTransaction();

        try {
            $submission = StudentAssignmentSubmission::where([
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ])->orderByDesc('id')->first();

            if (!$submission) {
                return response()->json([
                    'message' => 'Assignment has not been started'
                ], 400);
            }

            // if ($submission->status === 'graded' && $assignment->assignmentSet->isAutoGraded()) {
            //     return response()->json(['message' => 'Already graded'], 403);
            // }

            if ($assignment->isTimed() && $submission->status === 'submitted') {
                return response()->json([
                    'message' => 'Timed assignment cannot be resubmitted'
                ], 403);
            }

            $answers = $request->input('answers', []);

            if (!$assignment->isTimed() && empty($answers)) {
                return response()->json([
                    'message' => 'You must answer at least one question before submitting.'
                ], 422);
            }

            $submittedAt = now();
            $isLate = $assignment->deadline
                ? $submittedAt->greaterThan($assignment->deadline)
                : false;

            $isAutoGraded = in_array(
                $assignment->assignmentSet->type,
                ['reading', 'listening', 'multiple_choice']
            );
            $submission->update([
                'submitted_at' => $submittedAt,
                'is_late' => $isLate,
                'status' => $isAutoGraded ? 'graded' : 'submitted',
                'graded_at' => $isAutoGraded ? now() : null,
            ]);

            $assignmentSet = $assignment->assignmentSet;
            if (!$assignmentSet) {
                return response()->json([
                    'message' => 'Assignment does not belong to any AssignmentSet'
                ], 400);
            }

            $assignmentSet->load(['questions', 'parts.questions']);

            $validQuestionIds = collect()
                ->merge($assignmentSet->questions->pluck('id'))
                ->merge(
                    $assignmentSet->parts
                        ->flatMap(fn($part) => $part->questions)
                        ->pluck('id')
                )
                ->unique()
                ->values()
                ->toArray();

            StudentAssignmentAnswer::where('submission_id', $submission->id)->delete();

            foreach ($answers as $index => $answer) {
                if (!in_array($answer['question_id'], $validQuestionIds)) {
                    continue;
                }

                $question = Question::findOrFail($answer['question_id']);

                $selectedOptionId = $answer['selected_option_id'] ?? null;
                $answerText = $answer['answer_text'] ?? null;

                $answerFile = $request->file("answers.{$index}.file") ?? null;
                $fileUrl = null; 
                $filePublicId = null;
                $folderName = "material/student_answer_material";
                $timestamp = now()->format('dmY_His');

                $student = auth()->user()->student;
                $studentNameSlug = Str::slug($student['full_name'], '_');

                $submissionId = $submission['id'];

                $fileName =  $studentNameSlug . '_' . $timestamp . '_submission_id_' . $submissionId;

                if ($answerFile) {
                    $uploaded = $this->uploader->uploadFile($answerFile, $fileName, $folderName);
                    if (isset($uploaded['url'])) {
                        $fileUrl = $uploaded['url'];
                        $filePublicId = $uploaded['public_id'] ?? null;
                    }
                }

                // xử lý lưu file lên ổ đĩa SSD hosting

                $isCorrect = null;
                if ($question->isMultipleChoice() && $selectedOptionId) {
                    $option = QuestionOption::find($selectedOptionId);
                    $isCorrect = $option?->is_correct;
                }

                StudentAssignmentAnswer::create([
                    'submission_id' => $submission->id,
                    'question_id' => $question->id,
                    'selected_option_id' => $selectedOptionId,
                    'answer_text' => $answerText,
                    'is_correct' => $isCorrect,
                    'file_url' => $fileUrl,
                    'file_public_url' => $filePublicId,
                ]);
            }

            DB::commit();

            return response()->json([
                'message' => 'Submitted successfully',
                'submission' => $submission->load([
                    'answers.question',
                    'answers.selectedOption'
                ]),
            ], 200);
        } catch (\Throwable $e) {
            DB::rollBack();

            Log::error('Submit assignment failed', [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'exception' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Submit failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    public function autosave(Request $request, Assignment $assignment)
    {
        $student = $request->user()->student;

        if (!$student) {
            return response()->json(['message' => 'Not a student'], 403);
        }

        $answers = $request->input('answers', []);

        if (empty($answers)) {
            return response()->json(['message' => 'Nothing to save'], 200);
        }

        $submission = StudentAssignmentSubmission::firstOrCreate(
            [
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ],
            [
                'started_at' => now(),
                'status' => 'in_progress',
            ]
        );

        if ($submission->status === 'graded' && $assignment->assignmentSet->isAutoGraded()) {
            return response()->json(['message' => 'Submission locked'], 403);
        }

        foreach ($answers as $answer) {
            StudentAssignmentAnswer::updateOrCreate(
                [
                    'submission_id' => $submission->id,
                    'question_id' => $answer['question_id'],
                ],
                [
                    'selected_option_id' => $answer['selected_option_id'] ?? null,
                    'answer_text' => $answer['answer_text'] ?? null,
                ]
            );
        }

        return response()->json([
            'message' => 'Autosaved',
            'server_time' => now(),
        ]);
    }



    public function show(StudentAssignmentSubmission $submission)
    {
        $this->authorizeSubmission($submission);
        return response()->json($submission->load(['answers.selectedOption', 'assignment']));
    }

    private function authorizeSubmission($submission)
    {
        if ($submission->student_id !== Auth::id()) {
            abort(403);
        }
    }
}
