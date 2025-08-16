<?php

namespace App\EventSubscriber;

use ApiPlatform\Symfony\EventListener\EventPriorities;
use App\Entity\Order;
use App\Entity\PromotionCode;
use App\Entity\User;
use App\Validator\Constraints\StockAvailable;
use Doctrine\ORM\EntityManagerInterface;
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
    private const NOT_FOUND_CUSTOMER_ROLE_ERROR_MESSAGE = 'The assigned user must have a customer role';
    private const PROMOTION_CODE_INVALID_ERROR_MESSAGE = 'Promotion code invalid.';

    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly ValidatorInterface $validator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::VIEW => ['initOrder', EventPriorities::PRE_WRITE],
        ];
    }

    public function initOrder(ViewEvent $event): void
    {
        $result = $event->getControllerResult();
        $method = $event->getRequest()->getMethod();

        if (!$result instanceof Order || Request::METHOD_POST !== $method) {
            return;
        }

        $user = $this->tokenStorage->getToken()->getUser();
        $constraint = new StockAvailable();
        $violations = $this->validator->validate($result, $constraint);

        foreach ($violations as $violation) {
            throw new BadRequestHttpException($violation->getMessage());
        }

        $this->assignCustomer($result, $user);
        $result->setTotalPrice(Order::calculateTotalPrice($result));
        $this->checkPromotionCode($result);
    }

    private function assignCustomer(Order $order, User $user): void
    {
        $isAdmin = in_array(User::ROLE_ADMIN, $user->getRoles());

        if ($isAdmin) {
            if (!$order->getCustomer()) {
                throw new BadRequestHttpException(self::REQUIRED_CUSTOMER_FIELD_ERROR_MESSAGE);
            } elseif (!in_array(User::ROLE_CUSTOMER, $order->getCustomer()->getRoles())) {
                throw new BadRequestHttpException(self::NOT_FOUND_CUSTOMER_ROLE_ERROR_MESSAGE);
            }
        }

        if (!$isAdmin) {
            $order->setCustomer($user);
        }
    }

    private function checkPromotionCode(Order $order): void
    {
        if (null !== $order->getPromoCode()) {
            $promoCodeObject = $this->entityManager->getRepository(PromotionCode::class)
                ->findOneBy(['code' => $order->getPromoCode()]);

            if (!$promoCodeObject || !$promoCodeObject->isActive()) {
                throw new BadRequestHttpException(self::PROMOTION_CODE_INVALID_ERROR_MESSAGE);
            }

            $order->setPromotionCode($promoCodeObject);
            $totalPrice = $order->getTotalPrice();
            $order->setTotalPrice(
                $promoCodeObject->applyDiscount($totalPrice)
            );
        }
    }
}
