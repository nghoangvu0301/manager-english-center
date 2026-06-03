<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feedback extends Model
{
    use HasFactory;

    protected $table = 'feedbacks';

    protected $fillable = [
        'enrollment_id',
        'rating',
        'comment',
        'submitted_at',
    ];

    public function enrollment()
    {
        return $this->belongsTo(Enrollment::class);
    }
}