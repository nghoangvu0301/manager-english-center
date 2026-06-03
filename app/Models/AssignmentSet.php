<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentSet extends Model
{
    protected $table = 'assignment_sets';

    protected $fillable = [
        'title',
        'description',
        'created_by',
        'type',
    ];

    protected $casts = [
        'type' => 'string',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'assignment_set_id');
    }

    public function questions()
    {
        return $this->belongsToMany(Question::class, 'assignment_set_questions')
            ->withPivot('order_index')
            ->orderBy('order_index');
    }

    public function parts()
    {
        return $this->hasMany(AssignmentSetPart::class, 'assignment_set_id')
            ->orderBy('order_index');
    }

    public function isMultipleChoice()
    {
        return $this->type === 'multiple_choice';
    }
    public function isShortAnswer()
    {
        return $this->type === 'short_answer';
    }
    public function isEmail()
    {
        return $this->type === 'email';
    }
    public function isEssay()
    {
        return $this->type === 'essay';
    }
    public function isListening()
    {
        return $this->type === 'listening';
    }
    public function isSpeaking()
    {
        return $this->type === 'speaking';
    }
    public function isReading()
    {
        return $this->type === 'reading';
    }

    public function isFile()
    {
        return $this->type === 'file';
    }

    public function isAutoGraded(): bool
    {
        return in_array($this->type, [
            'reading',
            'listening',
            'multiple_choice',
        ]);
    }
}
