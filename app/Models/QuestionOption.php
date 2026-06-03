<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionOption extends Model
{
    protected $table = 'question_options';

    public $timestamps = false; // Chỉ có created_at

    protected $fillable = [
        'question_id',
        'content',
        'is_correct',
        'order_index',
    ];

    protected $casts = [
        'is_correct' => 'boolean',
        'order_index' => 'integer',
    ];

    /**
     * Quan hệ với Question
     */
    public function question()
    {
        return $this->belongsTo(Question::class);
    }

    /**
     * Scope: Lấy các option đúng
     */
    public function scopeCorrect($query)
    {
        return $query->where('is_correct', true);
    }

    /**
     * Scope: Sắp xếp theo order_index
     */
    public function scopeOrdered($query)
    {
        return $query->orderBy('order_index');
    }
}