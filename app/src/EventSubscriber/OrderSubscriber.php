<?php

namespace App\EventSubscriber;

use ApiPlatform\Symfony\EventListener\EventPriorities;
use App\Entity\Order;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;


final class OrderSubscriber implements EventSubscriberInterface
{
    private const INSUFFICIENT_STOCK_ERROR_MESSAGE = "Product '%s' has only %d unit(s) in stock.";

    public function __construct(private readonly TokenStorageInterface $tokenStorage)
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
        $totalPrice = 0;

        if (!$result instanceof Order || Request::METHOD_POST !== $method) {
            return;
        }

        foreach ($result->getOrderDetails() as $orderDetail) {
            if ($orderDetail->getQuantity() > $orderDetail->getProduct()->getStock()) {
                throw new BadRequestHttpException(sprintf(
                    self::INSUFFICIENT_STOCK_ERROR_MESSAGE,
                    $orderDetail->getProduct()->getName(),
                    $orderDetail->getProduct()->getStock()
                ));
            }
            $orderDetail->getProduct()->setStock(
                $orderDetail->getProduct()->getStock() - $orderDetail->getQuantity()
            );
            $totalPrice += $orderDetail->getProduct()->getPrice() * $orderDetail->getQuantity();
        }

        $result->setCustomer($this->tokenStorage->getToken()->getUser());
        $result->setTotalPrice($totalPrice);
    }
}
