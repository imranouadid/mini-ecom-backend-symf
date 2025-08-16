<?php

namespace App\EventSubscriber;

use ApiPlatform\Symfony\EventListener\EventPriorities;
use App\Entity\PromotionCode;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

final class PromotionCodeSubscriber implements EventSubscriberInterface
{
    private const CANNOT_DELETE_PROMOTION_CODE_ERROR_MESSAGE = 'You cannot delete a promotion code that has already been applied to an order.';

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::VIEW => [
                'checkBeforeDelete',
                EventPriorities::PRE_WRITE,
            ],
        ];
    }

    public function checkBeforeDelete(ViewEvent $event): void
    {
        $result = $event->getControllerResult();
        $method = $event->getRequest()->getMethod();

        if (!$result instanceof PromotionCode || Request::METHOD_DELETE !== $method) {
            return;
        }

        if (!$result->getOrders()->isEmpty()) {
            throw new BadRequestHttpException(self::CANNOT_DELETE_PROMOTION_CODE_ERROR_MESSAGE);
        }
    }
}
