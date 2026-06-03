<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentAssignmentSubmission extends Model
{
    protected $table = 'student_assignment_submissions';

    protected $fillable = [
        'assignment_id',
        'student_id',
        'submitted_at',
        'is_late',
        'status',
        'started_at',
    ];

    protected $casts = [
        'submitted_at' => 'datetime',
        'status' => 'string',
        'is_late' => 'boolean',
    ];

    public function assignment()
    {
        return $this->belongsTo(Assignment::class);
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function answers()
    {
        return $this->hasMany(StudentAssignmentAnswer::class, 'submission_id');
    }
    
}