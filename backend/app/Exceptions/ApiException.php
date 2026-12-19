<?php

namespace App\Exceptions;

use Exception;

/** A business rule was broken. Rendered as {code, message} in the user's language. */
class ApiException extends Exception
{
    public function __construct(
        public readonly string $errorCode,
        public readonly int $status = 422,
        public readonly array $replace = [],
        public readonly array $details = [],
    ) {
        parent::__construct($errorCode);
    }

    public function translatedMessage(): string
    {
        return __('errors.'.$this->errorCode, $this->replace);
    }
}
