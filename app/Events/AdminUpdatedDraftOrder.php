<?php

namespace App\Events;

use Illuminate\Queue\SerializesModels;

class AdminUpdatedDraftOrder
{
    use SerializesModels;

    public function __construct(public readonly array $order) {}
}
