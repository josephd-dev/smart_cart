<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerFacebookAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'shopify_id',
        'facebook_id',
        'name',
    ];
}
