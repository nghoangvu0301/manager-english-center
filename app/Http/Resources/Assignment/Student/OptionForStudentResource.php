<?php

namespace App\Http\Resources\Assignment\Student;

use Illuminate\Http\Resources\Json\JsonResource;

class OptionForStudentResource extends JsonResource
{
    public function toArray($request)
    {
        $canShowCorrect = $request->attributes->get('can_show_correct', false);

        return [
            'id' => $this->id,
            'content' => $this->content,

            // ⭐ CHỈ TRẢ KHI ĐƯỢC PHÉP
            'is_correct' => $canShowCorrect
                ? $this->is_correct
                : null,
        ];
    }
}
