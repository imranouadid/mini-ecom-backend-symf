<?php

namespace App\Doctrine;

use ApiPlatform\Doctrine\Orm\Extension\QueryCollectionExtensionInterface;
use ApiPlatform\Doctrine\Orm\Extension\QueryItemExtensionInterface;
use ApiPlatform\Metadata\Operation;
use App\Entity\Order;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use ApiPlatform\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use Doctrine\ORM\QueryBuilder;
use App\Entity\User;

class CurrentUserExtension implements QueryCollectionExtensionInterface, QueryItemExtensionInterface {

    public function __construct(
        private readonly TokenStorageInterface $tokenStorage,
        private readonly AuthorizationCheckerInterface $authorizationChecker
    ){}

    public function applyToCollection(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        ?Operation $operation = null,
        array $context = []
    ): void
    {
        $this->addWhereCurrentUser($queryBuilder, $resourceClass);
    }

    public function applyToItem(
        QueryBuilder $queryBuilder,
        QueryNameGeneratorInterface $queryNameGenerator,
        string $resourceClass,
        array $identifiers,
        ?Operation $operation = null,
        array $context = []
    ): void
    {
        $this->addWhereCurrentUser($queryBuilder, $resourceClass);
    }

    public function addWhereCurrentUser(QueryBuilder $queryBuilder, string $resourceClass): void
    {

        $user = $this->tokenStorage->getToken()->getUser();

        if (!$user instanceof User || $this->authorizationChecker->isGranted(User::ROLE_ADMIN)) {
            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];

        if($resourceClass === Order::class){
            $queryBuilder->andWhere("$rootAlias.customer = :currentUser");
            $queryBuilder->setParameter('currentUser', $user);
        }

    }
}
