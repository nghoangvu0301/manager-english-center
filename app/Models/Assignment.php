<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assignment extends Model
{
    protected $table = 'assignments';

    protected $fillable = [
        'lesson_id',
        'assignment_set_id',
        'deadline',
        'duration_minutes',
    ];

    protected $casts = [
        'deadline' => 'datetime',
        'lesson_id' => 'integer',
        'assignment_set_id' => 'integer',
        'duration_minutes' => 'integer',
    ];

    public function lesson()
    {
        return $this->belongsTo(Lesson::class);
    }

    public function assignmentSet()
    {
        return $this->belongsTo(AssignmentSet::class, 'assignment_set_id');
    }

    public function submissions()
    {
        return $this->hasMany(StudentAssignmentSubmission::class, 'assignment_id');
    }

    public function isTimed(): bool
    {
        return $this->duration_minutes !== null && $this->duration_minutes > 0;
    }

    public function isHomework(): bool
    {
        return $this->duration_minutes === null;
    }
}
