<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class DraftOrder extends Model
{
    /** @use HasFactory<\Database\Factories\DraftOrderFactory> */
    use HasFactory;

    protected $fillable = [
        'order_id',
        'customer_shopify_id',
        'status',
        'tag',
        'is_expire_notification_sent',
    ];

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_shopify_id', 'shopify_id');
    }
}
