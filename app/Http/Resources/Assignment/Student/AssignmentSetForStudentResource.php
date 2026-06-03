<?php

namespace App\Http\Resources\Assignment\Student;

use Illuminate\Http\Resources\Json\JsonResource;

class AssignmentSetForStudentResource extends JsonResource
{
    public function toArray($request)
    {
        $canShowCorrect = $request->attributes->get(
            'can_show_correct',
            false
        );

        return [
            'id' => $this->id,
            'title' => $this->title,

            'questions' => QuestionForStudentResource::collection(
                $this->questions
            ),

            'parts' => PartForStudentResource::collection(
                $this->parts
            ),
        ];
    }
}
