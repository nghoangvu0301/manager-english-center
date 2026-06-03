<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $table = 'questions';

    protected $fillable = [
        'title',
        'explanation',
        'question_type',
        'file_url',
        'file_public_id',
        'created_by',
        'assignment_set_id',
        'assignment_set_part_id',
    ];

    protected $casts = [
        'question_type' => 'string',
    ];

    public $timestamps = true;

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (auth()->check() && is_null($model->created_by)) {
                $model->created_by = auth()->id();
            }
        });

        static::updating(function ($model) {
            if (auth()->check() && is_null($model->created_by)) {
                $model->created_by = auth()->id();
            }
        });
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function options()
    {
        return $this->hasMany(QuestionOption::class)->ordered();
    }

    public function correctOptions()
    {
        return $this->hasMany(QuestionOption::class)->correct();
    }

    public function assignmentSets()
    {
        return $this->belongsToMany(AssignmentSet::class, 'assignment_set_questions')
            ->withPivot('order_index')
            ->orderByPivot('order_index');
    }

    public function answers()
    {
        return $this->hasMany(StudentAssignmentAnswer::class);
    }

    public function isMultipleChoice(): bool
    {
        return $this->question_type === 'multiple_choice';
    }

    public function isEssay(): bool
    {
        return $this->question_type === 'essay';
    }

    public function isEmail(): bool
    {
        return $this->question_type === 'email';
    }

    public function isShortAnswer(): bool
    {
        return $this->question_type === 'short_answer';
    }

    public function isFile(): bool
    {
        return $this->question_type === 'file';
    }

    public function getCorrectAnswerAttribute()
    {
        if (!$this->isMultipleChoice()) return null;
        return $this->correctOptions->pluck('content')->implode(', ');
    }

    public function correctOptionsCount(): int
    {
        return $this->correctOptions()->count();
    }

    public function isSingleChoice(): bool
    {
        return $this->isMultipleChoice() && $this->correctOptionsCount() === 1;
    }

    public function scopeOfType($query, $type)
    {
        return $query->where('question_type', $type);
    }

    public function part()
    {
        return $this->belongsTo(AssignmentSetPart::class, 'assignment_set_part_id');
    }
}
