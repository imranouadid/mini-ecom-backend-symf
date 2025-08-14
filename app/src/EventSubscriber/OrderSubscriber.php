<?php

namespace App\EventSubscriber;

use ApiPlatform\Symfony\EventListener\EventPriorities;
use App\Entity\Order;
use App\Entity\User;
use App\Validator\Constraints\StockAvailable;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;


final class OrderSubscriber implements EventSubscriberInterface
{
    private const REQUIRED_CUSTOMER_FIELD_ERROR_MESSAGE = "'customer' field is required.";

    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly ValidatorInterface    $validator
    )
    {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::VIEW => [
                'initOrder',
                EventPriorities::PRE_WRITE
            ]
        ];
    }

    public function initOrder(ViewEvent $event): void
    {
        $result = $event->getControllerResult();
        $method = $event->getRequest()->getMethod();
        $user = $this->tokenStorage->getToken()->getUser();

        if (!$result instanceof Order || Request::METHOD_POST !== $method) {
            return;
        }

        $constraint = new StockAvailable();
        $violations = $this->validator->validate($result, $constraint);

        foreach ($violations as $violation) {
            throw new BadRequestHttpException($violation->getMessage());
        }

        $this->assignCustomer($result, $user);
        $this->calculateTotalPrice($result);
    }

    private function calculateTotalPrice(Order $order): void
    {
        $total = 0;
        foreach ($order->getOrderDetails() as $detail) {
            $product = $detail->getProduct();
            $total += $product->getPrice() * $detail->getQuantity();
        }
        $order->setTotalPrice($total);
    }

    private function assignCustomer(Order $order, User $user): void
    {
        $isAdmin = in_array(User::ROLE_ADMIN, $user->getRoles());

        if ($isAdmin && $order->getCustomer() === null) {
            throw new BadRequestHttpException(self::REQUIRED_CUSTOMER_FIELD_ERROR_MESSAGE);
        }

        if (!$isAdmin) {
            $order->setCustomer($user);
        }
    }

}
