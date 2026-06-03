<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CenterInfo extends Model
{
    use HasFactory;

    protected $table = 'center_info';

    protected $fillable = [
        'mission',
        'vision',
        'about_text',
    ];

    // No relationships defined in the schema
}