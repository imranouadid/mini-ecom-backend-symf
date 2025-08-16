<?php

namespace App\EventSubscriber;

use ApiPlatform\Symfony\EventListener\EventPriorities;
use App\Entity\Category;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\KernelEvents;

final class CategorySubscriber implements EventSubscriberInterface
{
    private const CANNOT_DELETE_CATEGORY_ERROR_MESSAGE = 'This category cannot be deleted because it is already associated with one or more products.';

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

        if (!$result instanceof Category || Request::METHOD_DELETE !== $method) {
            return;
        }

        if (!$result->getProducts()->isEmpty()) {
            throw new ConflictHttpException(self::CANNOT_DELETE_CATEGORY_ERROR_MESSAGE);
        }
    }
}
