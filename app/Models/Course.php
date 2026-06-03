<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Course extends Model
{
    use HasFactory;

    protected $table = 'courses';

    protected $fillable = [
        'name',
        'description',
        'fee',
        'start_date',
        'end_date',
        'type',
        'status',
    ];

    public function classes()
    {
        return $this->hasMany(ClassModel::class);
    }

}