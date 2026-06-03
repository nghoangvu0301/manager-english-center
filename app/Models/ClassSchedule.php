<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClassSchedule extends Model
{
    use HasFactory;

    protected $table = 'class_schedule';

    protected $fillable = [
        'class_id',
        'day_of_week',
        'time_start',
        'time_end',
        'room_id',
        'note',
    ];

    public $timestamps = true;



    public function class()
    {
        return $this->belongsTo(ClassModel::class, 'class_id');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}