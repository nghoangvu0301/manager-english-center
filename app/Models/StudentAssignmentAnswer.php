<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentAssignmentAnswer extends Model
{
    protected $table = 'student_assignment_answers';

    protected $fillable = [
        'submission_id',
        'question_id',
        'selected_option_id',
        'answer_text',
        'feedback',
        'file_url',
        'file_public_id',
        'graded_by',
    ];

    public function submission()
    {
        return $this->belongsTo(StudentAssignmentSubmission::class);
    }

    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    public function selectedOption()
    {
        return $this->belongsTo(QuestionOption::class, 'selected_option_id');
    }

    public function grader()
    {
        return $this->belongsTo(Teacher::class, 'graded_by');
    }
}
