<?php

namespace App\Events;

class DraftOrderDeleted
{
    /**
     * Create a new event instance.
     */
    public function __construct(public array $shopifyOrder) {}
}
