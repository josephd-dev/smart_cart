<?php

namespace App\Events;

use App\Models\DraftOrder;
use Illuminate\Queue\SerializesModels;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Broadcasting\InteractsWithSockets;

class AdminCreatedDraftOrder
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public DraftOrder $draftOrder,
        public array $shopifyOrder
    ) {}
}
