<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AssignmentSetPart extends Model
{
    public $timestamps = false;
    protected $fillable = [
        'assignment_set_id',
        'title',
        'passage',
        'audio_url',
        'audio_public_id',
        'order_index',
    ];

    public function assignmentSet()
    {
        return $this->belongsTo(AssignmentSet::class);
    }

    public function questions()
    {
        return $this->hasMany(Question::class)->orderBy('created_at');
    }

    public function getPassageTextAttribute()
    {
        return $this->passage;
    }
}
