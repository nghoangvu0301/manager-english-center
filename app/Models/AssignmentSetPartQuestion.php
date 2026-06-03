<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentSetPartQuestion extends Model
{
    protected $table = 'assignment_set_part_questions';

    protected $fillable = [
        'assignment_set_part_id',
        'question_id',
        'order_index',
    ];

    public function part()
    {
        return $this->belongsTo(AssignmentSetPart::class, 'assignment_set_part_id');
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}
