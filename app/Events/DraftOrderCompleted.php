<?php

namespace App\Events;

use App\Models\DraftOrder;
use Illuminate\Queue\SerializesModels;

class DraftOrderCompleted
{
    use SerializesModels;

    public function __construct(public readonly DraftOrder $draftOrder) {}
}
