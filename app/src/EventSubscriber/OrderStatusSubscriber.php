<?php

namespace App\EventSubscriber;

use ApiPlatform\Symfony\EventListener\EventPriorities;
use App\Entity\Order;
use App\Validator\Constraints\StockAvailable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class OrderStatusSubscriber implements EventSubscriberInterface
{
    private const INVALID_CHANGED_ORDER_STATUS_ERROR_MESSAGE = "Invalid status change from '%s' to '%s'.";

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::VIEW => [
                'updateOrderStatus', EventPriorities::PRE_WRITE,
            ],
        ];
    }

    public function updateOrderStatus(ViewEvent $event): void
    {
        $order = $event->getControllerResult();
        $method = $event->getRequest()->getMethod();

        if (!$order instanceof Order || Request::METHOD_PATCH !== $method) {
            return;
        }

        $oldOrder = $this->entityManager->getUnitOfWork()->getOriginalEntityData($order);
        $oldStatus = $oldOrder['status'];
        $newStatus = $order->getStatus();

        if ($oldStatus !== $newStatus) {
            if (!in_array($newStatus, Order::ALLOWED_TRANSITIONS[$oldStatus] ?? [], true)) {
                throw new BadRequestHttpException(sprintf(self::INVALID_CHANGED_ORDER_STATUS_ERROR_MESSAGE, $oldStatus, $newStatus));
            }

            if (Order::PENDING_STATUS === $oldStatus && Order::PROCESSED_STATUS === $newStatus) {
                $constraint = new StockAvailable();
                $violations = $this->validator->validate($order, $constraint);

                foreach ($violations as $violation) {
                    throw new BadRequestHttpException($violation->getMessage());
                }

                foreach ($order->getOrderDetails() as $item) {
                    $product = $item->getProduct();
                    $orderedQuantity = $item->getQuantity();
                    $product->reduceStock($orderedQuantity);
                }
            }
        }
    }
}
