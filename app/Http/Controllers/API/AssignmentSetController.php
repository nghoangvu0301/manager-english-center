<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSet;
use App\Models\Assignment;
use App\Models\AssignmentSetPart;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\StudentAssignmentSubmission;
use App\Services\CloudinaryUploadService;
use App\Services\LocalUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use App\Http\Resources\Assignment\Student\AssignmentSetForStudentResource;
use Carbon\Carbon;

class AssignmentSetController extends Controller
{
    protected $uploader;

    public function __construct(LocalUploadService $uploader)
    {
        $this->uploader = $uploader;
    }

    public function index()
    {
        $sets = AssignmentSet::with('creator')
            ->withCount(['questions as questions_count' => function ($q) {
                $q->whereNull('assignment_set_part_id');
            }])
            ->with(['questions' => function ($q) {
                $q->with(['options' => function ($o) {
                    $o->orderBy('order_index');
                }])->orderByPivot('order_index');
            }])
            ->with(['parts' => function ($q) {
                $q->orderBy('order_index')
                    ->with(['questions' => function ($qq) {
                        $qq->with(['options' => function ($o) {
                            $o->orderBy('order_index');
                        }])->orderBy('created_at');
                    }]);
            }])
            ->orderByDesc('created_at')
            ->get();

        return response()->json($sets);
    }

    public function show(AssignmentSet $assignmentSet)
    {
        $assignmentSet->load([
            'creator',
            'questions' => function ($q) {
                $q->with(['options' => function ($o) {
                    $o->orderBy('order_index');
                }])->orderByPivot('order_index');
            },
            'parts' => function ($p) {
                $p->orderBy('order_index')
                    ->with(['questions' => function ($q) {
                        $q->with(['options' => function ($o) {
                            $o->orderBy('order_index');
                        }])->orderBy('created_at');
                    }]);
            },
        ]);

        return response()->json($assignmentSet);
    }

    public function showForStudent(Request $request, Assignment $assignment)
    {
        $student = $request->user()->student;

        if (!$student) {
            return response()->json(['message' => 'User is not a student'], 403);
        }

        // 🔹 submission gắn trực tiếp với assignment
        $submission = StudentAssignmentSubmission::where([
            'assignment_id' => $assignment->id,
            'student_id' => $student->id,
        ])
            ->with(['answers.question', 'answers.selectedOption'])
            ->first();

        $canShowCorrect = $submission
            && in_array($submission->status, ['submitted', 'graded']);

        // 🔹 Load assignment set thông qua assignment
        $assignment->load([
            'assignmentSet.creator',
            'assignmentSet.questions' => function ($q) use ($canShowCorrect) {
                $q->with(['options' => function ($o) use ($canShowCorrect) {
                    $o->orderBy('order_index');

                    // Ẩn đáp án khi chưa nộp
                    if (!$canShowCorrect) {
                        $o->select([
                            'id',
                            'question_id',
                            'content',
                            'order_index',
                        ]);
                    }
                }])->orderByPivot('order_index');
            },
            'assignmentSet.parts' => function ($p) use ($canShowCorrect) {
                $p->orderBy('order_index')
                    ->with(['questions' => function ($q) use ($canShowCorrect) {
                        $q->with(['options' => function ($o) use ($canShowCorrect) {
                            $o->orderBy('order_index');

                            if (!$canShowCorrect) {
                                $o->select([
                                    'id',
                                    'question_id',
                                    'content',
                                    'order_index',
                                ]);
                            }
                        }])->orderBy('created_at');
                    }]);
            },
        ]);

        return response()->json([
            'assignment' => $assignment,
            'assignment_set' => $assignment->assignmentSet,
            'submission' => $submission ? [
                'id' => $submission->id,
                'status' => $submission->status,
                'submitted_at' => $submission->submitted_at,
                'started_at' => $submission->started_at,
                'answers' => $submission->answers,
            ] : null,
            'is_timed' => $assignment->isTimed(),
            'server_time' => now(),
        ]);
    }


    public function store(Request $request)
    {
        $data = $this->validateRequest($request);

        DB::beginTransaction();
        try {
            $set = AssignmentSet::create([
                'title'       => $data['title'],
                'description' => $data['description'] ?? null,
                'type'        => $data['type'],
                'created_by'  => Auth::id(),
            ]);

            $this->processChildData($set, $request);

            DB::commit();

            return response()->json($this->loadFullData($set), 201);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Lỗi tạo bộ đề: ' . $e->getMessage()], 500);
        }
    }

    public function update(Request $request, AssignmentSet $assignmentSet)
    {
        $data = $this->validateRequest($request, true);

        DB::beginTransaction();
        try {
            $assignmentSet->update([
                'title'       => $data['title'] ?? $assignmentSet->title,
                'description' => $data['description'] ?? $assignmentSet->description,
                'type'        => $data['type'] ?? $assignmentSet->type,
            ]);

            $this->updateChildData($assignmentSet, $request);

            DB::commit();

            return response()->json($this->loadFullData($assignmentSet), 200);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Lỗi cập nhật: ' . $e->getMessage()], 500);
        }
    }

    public function destroy(AssignmentSet $assignmentSet)
    {
        DB::beginTransaction();
        try {
            $this->deleteOldData($assignmentSet);
            $assignmentSet->delete();

            DB::commit();
            return response()->json(['message' => 'Xóa thành công'], 204);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['error' => 'Lỗi xóa: ' . $e->getMessage()], 500);
        }
    }

    // ===================================================================
    // PRIVATE METHODS
    // ===================================================================

    private function validateRequest(Request $request, $isUpdate = false)
    {
        $rules = [
            'title'       => [$isUpdate ? 'sometimes' : 'required', 'string', 'max:255'],
            'description' => 'nullable|string',
            'type'        => [$isUpdate ? 'sometimes' : 'required', Rule::in([
                'multiple_choice',
                'short_answer',
                'essay',
                'email',
                'speaking',
                'listening',
                'reading',
                'file'
            ])],
        ];

        // Cho loại có part
        $rules += [
            'parts'                   => 'array',
            'parts.*.title'           => 'required_with:parts|string',
            'parts.*.passage'         => 'nullable|string',
            'parts.*.audio_file'      => 'nullable|file|mimes:mp3,wav,ogg,m4a,mp4|max:51200',
            'parts.*.questions'       => 'required_with:parts|array',
            'parts.*.questions.*.title' => 'required|string',
            'parts.*.questions.*.explanation' => 'nullable|string',
            'parts.*.questions.*.options' => 'array',
            'parts.*.questions.*.options.*.content' => 'required_with:parts.*.questions.*.options|string',
            'parts.*.questions.*.options.*.is_correct' => 'required_with:parts.*.questions.*.options|boolean',
        ];

        // Cho loại không part (trừ listening/reading)
        $rules += [
            'questions'                     => 'array',
            'questions.*.title'             => 'required_with:questions|string',
            'questions.*.explanation'       => 'nullable|string',
            'questions.*.options'           => 'array',
            'questions.*.options.*.content' => 'required_with:questions.*.options|string',
            'questions.*.options.*.is_correct' => 'required_with:questions.*.options|boolean',
            'questions.*.file' => 'nullable|file|max:10000',


        ];

        return $request->validate($rules);
    }

    private function processChildData(AssignmentSet $set, Request $request)
    {
        $type = $request->input('type') ?? $set->type;

        if (in_array($type, ['listening', 'reading']) && $request->has('parts')) {
            $this->createPartsWithQuestions($set, $request->parts, $request);
        } elseif ($request->has('questions')) {
            $this->createQuestionsToSet($set, $request->questions);
        }
    }

    private function updateChildData(AssignmentSet $set, Request $request)
    {
        $type = $request->input('type') ?? $set->type;

        if (in_array($type, ['listening', 'reading']) && $request->has('parts')) {
            $this->updatePartsWithQuestions($set, $request->parts, $request);
        } elseif ($request->has('questions')) {
            $this->updateQuestionsOfSet($set, $request->questions);
        }
    }


    private function createPartsWithQuestions(AssignmentSet $set, array $partsData, Request $request)
    {
        foreach ($partsData as $index => $partData) {
            $audioUrl = null;
            $audioPublicId = null;
            $folderName = "audio/listening_audio";

            // part_1_listening_test_01_09012026_212843_part_id_19
            // tên_part_tên_đề_ngaythangnam_giophutgiay_part_id_...

            $part = $set->parts()->create([
                'title'           => $partData['title'],
                'passage'         => $partData['passage'] ?? null,
                'audio_url'       => $audioUrl,
                'audio_public_id' => $audioPublicId,
                'order_index'     => $index,
            ]);

            $timestamp = now()->format('dmY_His');
            $audioName = $part['title'] . '_' . $set['title'] . '_' . $timestamp . '_part_id_' . $part['id'];

            if ($request->hasFile("parts.{$index}.audio_file")) {
                $uploaded = $this->uploader->uploadAudio($request->file("parts.{$index}.audio_file"), $audioName, $folderName);

                $part->audio_url = $uploaded['url'];
                $part->audio_public_id = $uploaded['public_id'];
                $part->save();
            }

            if (!empty($partData['questions'])) {
                foreach ($partData['questions'] as $qIndex => $qData) {
                    $question = Question::create([
                        'title'                => $qData['title'],
                        'explanation'          => $qData['explanation'] ?? null,
                        'question_type'        => 'multiple_choice',
                        'created_by'           => Auth::id(),
                        'assignment_set_part_id' => $part->id,
                    ]);

                    if (!empty($qData['options'])) {
                        $this->createOptions($question, $qData['options']);
                    }
                }
            }
        }
    }

    private function updatePartsWithQuestions(AssignmentSet $set, array $partsData, Request $request)
    {
        $existingPartIds = $set->parts()->pluck('id')->toArray();
        $incomingPartIds = collect($partsData)->pluck('id')->filter()->toArray();
        $folderName = "audio/listening_audio";
        // Xóa các part bị remove
        $partsToDelete = array_diff($existingPartIds, $incomingPartIds);
        if (!empty($partsToDelete)) {
            AssignmentSetPart::whereIn('id', $partsToDelete)->each(function ($part) use ($folderName) {
                if ($part->audio_public_id) {
                    $this->uploader->delete($part->audio_public_id, $folderName);
                }
                $part->questions()->delete();
                $part->delete();
            });
        }

        foreach ($partsData as $index => $partData) {

            if (!empty($partData['id'])) {
                // UPDATE mode
                $part = AssignmentSetPart::findOrFail($partData['id']);
            } else {
                // CREATE mode
                $part = $set->parts()->create([
                    'title'           => $partData['title'],
                    'passage'         => $partData['passage'] ?? null,
                    'order_index'     => $index,
                ]);
            }

            // -------------------------------
            // AUDIO UPDATE – CHỈ replace KHI CÓ FILE MỚI
            // -------------------------------
            if ($request->hasFile("parts.$index.audio_file")) {

                if ($part->audio_public_id) {
                    $this->uploader->delete($part->audio_public_id, $folderName);
                }


                $timestamp = now()->format('dmY_His');
                $audioName = $part['title'] . '_' . $set['title'] . '_' . $timestamp . '_part_id_' . $part['id'];

                $uploaded = $this->uploader->uploadAudio($request->file("parts.$index.audio_file"), $audioName, $folderName);
                $part->audio_url = $uploaded['url'];
                $part->audio_public_id = $uploaded['public_id'];
            } else {
                $part->audio_url = $partData['audio_url'] ?? $part->audio_url;
                $part->audio_public_id = $partData['audio_public_id'] ?? $part->audio_public_id;
            }


            // Không có file mới → giữ nguyên audio hiện tại

            $part->title = $partData['title'];
            $part->passage = $partData['passage'] ?? $part->passage;
            $part->order_index = $index;
            $part->save();

            // Update câu hỏi
            if (isset($partData['questions'])) {
                $this->updateQuestionsInPart($part, $partData['questions']);
            }
        }
    }

    private function updateQuestionsInPart(AssignmentSetPart $part, array $questionsData)
    {
        // 1. Lấy danh sách ID câu hỏi hiện có trong DB
        $existingIds = $part->questions()->pluck('id')->toArray();

        // 2. Lấy danh sách ID được gửi từ FE
        $incomingIds = collect($questionsData)
            ->pluck('id')
            ->filter() // bỏ null
            ->toArray();

        // 3. Tìm những câu hỏi bị xóa (không còn trong FE)
        $toDelete = array_diff($existingIds, $incomingIds);

        if (!empty($toDelete)) {
            Question::whereIn('id', $toDelete)->delete();
        }

        // 4. Update hoặc tạo mới câu hỏi
        foreach ($questionsData as $qData) {

            // ---- Nếu có id → tìm câu hỏi thuộc đúng PART ----
            if (!empty($qData['id'])) {
                $question = $part->questions()->find($qData['id']);

                // Nếu không tìm thấy → không update lung tung
                if (!$question) {
                    continue;
                }
            }
            // ---- Nếu không có id → tạo mới ----
            else {
                $question = new Question([
                    'assignment_set_part_id' => $part->id,
                    'created_by' => Auth::id()
                ]);
            }

            // Set dữ liệu
            $question->title = $qData['title'];
            $question->explanation = $qData['explanation'] ?? null;
            $question->question_type = 'multiple_choice';
            $question->save();

            // Update options
            if (!empty($qData['options'])) {
                $this->updateOptions($question, $qData['options']);
            }
        }
    }

    private function updateOptions(Question $question, array $optionsData) //cần check lại
    {
        // Lấy danh sách ID option hiện có
        $existingIds = $question->options()->pluck('id')->toArray();

        // Lấy danh sách ID option từ FE
        $incomingIds = collect($optionsData)
            ->pluck('id')
            ->filter()
            ->toArray();

        // Tìm option bị xóa
        $toDelete = array_diff($existingIds, $incomingIds);

        if (!empty($toDelete)) {
            QuestionOption::whereIn('id', $toDelete)->delete();
        }

        // Update hoặc tạo mới option
        foreach ($optionsData as $index => $optData) {

            if (!empty($optData['id'])) {
                $option = $question->options()->find($optData['id']);
                if (!$option) {
                    continue;
                }
            } else {
                $option = new QuestionOption([
                    'question_id' => $question->id
                ]);
            }

            $option->content = $optData['content'];
            $option->is_correct = filter_var($optData['is_correct'], FILTER_VALIDATE_BOOLEAN);
            $option->order_index = $index;
            $option->save();
        }
    }

    private function updateOptionsSafe(Question $question, array $optionsData)
    {
        $existingIds = $question->options()->pluck('id')->toArray();

        $incomingIds = collect($optionsData)
            ->pluck('id')
            ->filter()
            ->toArray();

        $toDelete = array_diff($existingIds, $incomingIds);

        if (!empty($toDelete)) {
            QuestionOption::whereIn('id', $toDelete)->delete();
        }

        foreach ($optionsData as $index => $optData) {

            if (!empty($optData['id'])) {
                $option = $question->options()->find($optData['id']);
                if (!$option) {
                    continue;
                }
            } else {
                $option = new QuestionOption([
                    'question_id' => $question->id
                ]);
            }

            $option->content = $optData['content'];
            $option->is_correct = filter_var($optData['is_correct'], FILTER_VALIDATE_BOOLEAN);
            $option->order_index = $index;
            $option->save();
        }
    }

    private function updateQuestionsOfSet(AssignmentSet $set, array $questionsData)
    {
        // 1. ID câu hỏi hiện có trong DB (qua pivot)
        $existingIds = $set->questions()->pluck('questions.id')->toArray();

        // 2. ID FE gửi lên
        $incomingIds = collect($questionsData)
            ->pluck('id')
            ->filter()
            ->toArray();

        // 3. Những câu bị xoá
        $toDelete = array_diff($existingIds, $incomingIds);

        if (!empty($toDelete)) {
            // Detach pivot
            $set->questions()->detach($toDelete);

            // Xoá question
            Question::whereIn('id', $toDelete)->delete();
        }

        // 4. Update / Create
        foreach ($questionsData as $index => $qData) {

            if (!empty($qData['id'])) {
                $question = $set->questions()->where('questions.id', $qData['id'])->first();
                if (!$question) {
                    continue;
                }
            } else {
                $question = new Question([
                    'created_by' => Auth::id(),
                ]);
            }

            $question->title = $qData['title'];
            $question->explanation = $qData['explanation'] ?? null;
            // $question->question_type = $qData['type'];

            $question = $set->questions()->where('questions.id', $qData['id'])->first();
            $fileUrl = $question ? $question->file_url : null;
            $filePublicId = $question ? $question->file_public_id : null;
            $file = null;

            if (isset($qData['file'])) {
                $file = $qData['file'];
            }

            if ($file) {
                $nameOnly = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
                $folderName = "material/assignment_material";
                $timestamp = now()->format('dmY_His');
                $fileName =  $nameOnly . '_' . $timestamp . '_' . $set['id'];

                $uploaded = $this->uploader->uploadFile($file, $fileName, $folderName);

                if (isset($uploaded['url'])) {
                    $fileUrl = $uploaded['url'];
                    $filePublicId = $uploaded['public_id'] ?? null;
                    if ($question->file_public_id) {
                        $oldFileName = $question->file_public_id;
                        $this->uploader->delete($oldFileName, $folderName);
                    }
                }
            }

            $question->file_url = $fileUrl;
            $question->file_public_id = $filePublicId;

            $question->save();

            // Attach nếu là câu mới
            if (empty($qData['id'])) {
                $set->questions()->attach($question->id, ['order_index' => $index]);
            } else {
                // Update order_index nếu cần
                $set->questions()->updateExistingPivot(
                    $question->id,
                    ['order_index' => $index]
                );
            }

            // Update options
            if (!empty($qData['options'])) {
                $this->updateOptionsSafe($question, $qData['options']);
            }
        }
    }


    private function createQuestionsToSet(AssignmentSet $set, array $questionsData)
    {
        $orderIndex = 0;
        foreach ($questionsData as $qData) {
            $fileUrl = null;
            $filePublicId = null;

            $file = null;

            if (isset($qData['file'])) {
                $file = $qData['file'];
            }

            if ($file) {
                $nameOnly = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);

                $folderName = "material/assignment_material";
                $timestamp = now()->format('dmY_His');
                // tên đề + thời gian + assinmentSetId_99
                $fileName =  $nameOnly . '_' . $timestamp . '_' . $set['id'];

                $uploaded = $this->uploader->uploadFile($file, $fileName, $folderName);
                if (isset($uploaded['url'])) {
                    $fileUrl = $uploaded['url'];
                    $filePublicId = $uploaded['public_id'] ?? null;
                }
            }

            $question = Question::create([
                'title'         => $qData['title'],
                'explanation'   => $qData['explanation'] ?? null,
                'question_type' => $set->type, // dùng type của set
                'created_by'    => Auth::id(),
                'file_url' => $fileUrl,
                'file_public_id' => $filePublicId,
            ]);

            if (!empty($qData['options'])) {
                $this->createOptions($question, $qData['options']);
            }

            // Gắn vào set qua pivot
            $set->questions()->attach($question->id, ['order_index' => $orderIndex++]);
        }
    }

    private function createOptions(Question $question, array $optionsData)
    {
        foreach ($optionsData as $oIndex => $opt) {
            $question->options()->create([
                'content'     => $opt['content'],
                'is_correct'  => filter_var($opt['is_correct'], FILTER_VALIDATE_BOOLEAN),
                'order_index' => $oIndex,
            ]);
        }
    }

    private function deleteOldData(AssignmentSet $assignmentSet)
    {
        $folderName = "audio/listening_audio";
        foreach ($assignmentSet->parts as $part) {
            if ($part->audio_public_id) {
                $this->uploader->delete($part->audio_public_id, $folderName);
            }
        }

        $questionIdsInParts = $assignmentSet->parts->pluck('questions.*.id')->flatten();
        $questionIdsInSet   = $assignmentSet->questions->pluck('id');

        $allQuestionIds = $questionIdsInParts->merge($questionIdsInSet)->unique();

        $assignmentSet->questions()->detach();

        $assignmentSet->parts()->delete();

        if ($allQuestionIds->isNotEmpty()) {
            Question::whereIn('id', $allQuestionIds)->delete();
        }
    }

    private function loadFullData(AssignmentSet $set)
    {
        return $set->load([
            'creator',
            'questions' => function ($q) {
                $q->with(['options' => function ($o) {
                    $o->orderBy('order_index');
                }])->orderByPivot('order_index');
            },
            'parts' => function ($p) {
                $p->orderBy('order_index')
                    ->with(['questions' => function ($q) {
                        $q->with(['options' => function ($o) {
                            $o->orderBy('order_index');
                        }])->orderBy('created_at');
                    }]);
            },
        ]);
    }
}
