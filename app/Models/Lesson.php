<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'class_id',
        'lesson_number',
        'title',
        'description',
        'lesson_date',
        'start_time',
        'end_time',
        'is_published',
        'is_visible',
        'last_published_at',
        'last_edited_by',
    ];

    protected $casts = [
        'is_published' => 'boolean',
        'is_visible' => 'boolean',
        'lesson_date' => 'date',
        'last_published_at' => 'datetime',
    ];

    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function assignments()
    {
        return $this->hasMany(Assignment::class, 'lesson_id');
    }

    public function lessonMaterials()
    {
        return $this->hasMany(LessonMaterial::class, 'lesson_id');
    }

    public static function getNextLessonNumber($classId)
    {
        $max = static::where('class_id', $classId)->max('lesson_number');
        return $max ? $max + 1 : 1;
    }

    protected static function booted()
    {
        static::creating(function ($lesson) {
            if (is_null($lesson->lesson_number)) {
                $lesson->lesson_number = static::getNextLessonNumber($lesson->class_id);
            }
        });
    }
}