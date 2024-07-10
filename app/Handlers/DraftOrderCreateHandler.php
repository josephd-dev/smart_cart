<?php

namespace App\Handlers;

class DraftOrderCreateHandler
{
    public function handle(string $shopName, array $order): void
    {
        info($order);
    }
}
