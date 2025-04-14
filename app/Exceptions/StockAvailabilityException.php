<?php

namespace App\Exceptions;

use Exception;

class StockAvailabilityException extends Exception
{
    protected array $payload;

    public function __construct(string $message, array $lineItem = [])
    {
        $this->payload = [
            'lowStock' => true,
            'error' => true,
            'message' => $message,
            'lineItem' => $lineItem,
        ];

        parent::__construct($message);
    }

    public function toResponse(): array
    {
        return $this->payload;
    }
}
