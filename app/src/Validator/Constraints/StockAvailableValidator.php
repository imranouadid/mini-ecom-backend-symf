<?php

namespace App\Validator\Constraints;

use App\Entity\Order;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;


class StockAvailableValidator extends ConstraintValidator
{
    /**
     * @param Order $order
     * @param Constraint $constraint
     */
    public function validate($order, Constraint $constraint): void
    {
        if (!$order instanceof Order) {
            return;
        }

        foreach ($order->getOrderDetails() as $detail) {
            $product = $detail->getProduct();
            if ($detail->getQuantity() > $product->getStock()) {
                $this->context->buildViolation($constraint->message)
                    ->setParameter('%product%', $product->getName())
                    ->setParameter('%stock%', (string)$product->getStock())
                    ->addViolation();
            }
        }
    }
}
