<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class FacebookCustomer extends Model
{
    /** @use HasFactory<\Database\Factories\FacebookCustomerFactory> */
    use HasFactory;

    protected $fillable = [
        'shopify_id',
        'name',
    ];
}
