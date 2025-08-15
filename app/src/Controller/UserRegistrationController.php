<?php

namespace App\Controller;

use ApiPlatform\Validator\Exception\ValidationException;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsController]
class UserRegistrationController
{
    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(User $data, ValidatorInterface $validator): User
    {
        $errors = $validator->validate($data);

        if (count($errors) > 0) {
            throw new ValidationException($errors);
        }

        $hashedPassword = $this->passwordHasher->hashPassword($data, $data->getPassword());
        $data->setPassword($hashedPassword);

        $data->setRoles([User::ROLE_USER, User::ROLE_CUSTOMER]);

        $this->entityManager->persist($data);
        $this->entityManager->flush();

        return $data;
    }
}
