<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClassTracking extends Model
{
    use HasFactory;

    protected $table = 'class_tracking';

    protected $fillable = [
        'class_id',
        'teacher_id',
        'date',
        'notes',
        'attendance',
    ];

    protected $casts = [
        'attendance' => 'array',
    ];

    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function teacher()
    {
        return $this->belongsTo(Teacher::class);
    }
}