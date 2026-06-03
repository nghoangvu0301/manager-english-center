<?php

namespace App\Http\Resources\Assignment\Student;

use Illuminate\Http\Resources\Json\JsonResource;

class QuestionForStudentResource extends JsonResource
{
    public function toArray($request)
    {
        $canShowCorrect = $request->attributes->get(
            'can_show_correct',
            false
        );

        return [
            'id' => $this->id,
            'content' => $this->content,

            'options' => $this->options->map(function ($o) use ($canShowCorrect) {
                return [
                    'id' => $o->id,
                    'content' => $o->content,

                    'is_correct' => $canShowCorrect
                        ? $o->is_correct
                        : null,
                ];
            }),
        ];
    }
}
