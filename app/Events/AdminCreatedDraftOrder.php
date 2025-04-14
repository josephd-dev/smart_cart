<?php

namespace App\Events;

use App\Models\DraftOrder;

class AdminCreatedDraftOrder
{
    public function __construct(
        public DraftOrder $draftOrder,
        public array $shopifyOrder
    ) {}
}
