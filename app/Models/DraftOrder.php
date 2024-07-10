<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DraftOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'customer_shopify_id',
        'status',
        'tag',
        'is_expire_notification_sent',
    ];
}
