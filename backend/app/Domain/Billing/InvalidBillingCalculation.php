<?php

namespace App\Domain\Billing;

use DomainException;

class InvalidBillingCalculation extends DomainException
{
    public function __construct(
        public readonly string $field,
        string $message,
    ) {
        parent::__construct($message);
    }
}
