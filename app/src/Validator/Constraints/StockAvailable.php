<?php

namespace App\Validator\Constraints;

use Symfony\Component\Validator\Constraint;


#[\Attribute]
class StockAvailable extends Constraint
{
    public string $message = "Product '%product%' has only %stock% unit(s) in stock.";

    public function getTargets(): string
    {
        return self::CLASS_CONSTRAINT;
    }
}
