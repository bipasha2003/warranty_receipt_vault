<?php

namespace App\Services\Ai;

use RuntimeException;

class AiParsingException extends RuntimeException
{
    public function __construct(string $message, public readonly bool $retryable = true)
    {
        parent::__construct($message);
    }
}
