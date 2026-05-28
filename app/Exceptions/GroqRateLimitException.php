<?php

namespace App\Exceptions;

use RuntimeException;

class GroqRateLimitException extends RuntimeException
{
    public function report(): bool
    {
        return false;
    }
}
