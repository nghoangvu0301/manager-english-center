<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentSetQuestion extends Model
{
    protected $table = 'assignment_set_questions';

    public $timestamps = false;

    protected $fillable = [
        'assignment_set_id',
        'question_id',
        'order_index',
    ];

    public function assignmentSet()
    {
        return $this->belongsTo(AssignmentSet::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }
}