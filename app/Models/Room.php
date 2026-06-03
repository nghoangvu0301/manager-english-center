<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    use HasFactory;

    protected $table = 'rooms';

    protected $fillable = [
        'name',
        'capacity',
        'location',
    ];

    public function classes()
    {
        return $this->hasMany(ClassModel::class);
    }

    public function schedules()
    {
        return $this->hasMany(ClassSchedule::class);
    }
}