<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class WaitList extends Model
{
    /** @use HasFactory<\Database\Factories\WaitListFactory> */
    use HasFactory;

    protected $fillable = [
        'facebook_customer_id',
        'shopify_product_id',
        'created_at',
    ];
}
