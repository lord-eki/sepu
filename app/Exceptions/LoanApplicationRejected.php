<?php

namespace App\Exceptions;

use DomainException;

class LoanApplicationRejected extends DomainException
{
    // Carries the reason an application was refused, plus any extra data the form can show.
    public function __construct(string $message, public readonly array $details = [])
    {
        parent::__construct($message);
    }
}
