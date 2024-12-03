<?php

namespace App\Exceptions;

use Exception;

class StockAvailabilityException extends Exception
{
    public function __construct(string $message = 'Stock is insufficient for the requested quantity.', int $code = 0, ?Exception $previous = null)
    {
        parent::__construct($message, $code, $previous);
    }
}
