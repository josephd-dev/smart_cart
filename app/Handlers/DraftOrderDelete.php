<?php

namespace App\Handlers;

class DraftOrderDelete
{
    public function handle(string $shopName, array $order): void
    {
        info($order);
    }
}
