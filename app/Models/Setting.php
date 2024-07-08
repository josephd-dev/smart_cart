<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'lvl1',
        'lvl2',
        'lvl3',
        'lvl4',
        'lvl5',
    ];
}
