<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerFacebookDetails extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_shopify_id',
        'customer_facebook_id',
    ];
}
