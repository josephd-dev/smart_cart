<?php

namespace App\Handlers;

class DraftOrderUpdateHandler
{
    public function handle(string $shopName, array $order): void
    {
        info($order);
    }
}
