<?php

namespace App\Http\Resources\Assignment\Student;

use Illuminate\Http\Resources\Json\JsonResource;

class PartForStudentResource extends JsonResource
{
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'order_index' => $this->order_index,
            'questions' => QuestionForStudentResource::collection($this->questions),
        ];
    }
}

