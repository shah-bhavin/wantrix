<?php

namespace App\Services\Whatsapp;

use RuntimeException;

class CloudApiException extends RuntimeException
{
    public function __construct(string $message, int $code = 0, public ?string $details = null)
    {
        parent::__construct($message, $code);
    }
}
