<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;


#[AsCommand(
    name: 'app:create-admin-account',
    description: 'Create new admin account',
)]
class CreateAdminAccountCommand extends Command
{
    private const SUCCESS_CREATE_ACCOUNT_MESSAGE = 'Admin account successfully created!';
    private const COMMAND_DESCRIPTION = 'Creates a new admin account';


    public function __construct(
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly EntityManagerInterface      $entityManager,
        private readonly ValidatorInterface          $validator
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->setDescription(self::COMMAND_DESCRIPTION);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $helper = $this->getHelper('question');

        $firstName = $this->askAndValidate($helper, $input, $output, $io, 'First name', 'firstName');
        $lastName = $this->askAndValidate($helper, $input, $output, $io, 'Last name', 'lastName');
        $email = $this->askAndValidate($helper, $input, $output, $io, 'Email', 'email');
        $password = $this->askPassword($helper, $input, $output, $io);

        $user = new User();
        $user->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setRoles([User::ROLE_USER, User::ROLE_ADMIN])
            ->setPassword($this->passwordHasher->hashPassword($user, $password));

        $userErrors = $this->validator->validate($user);

        if (count($userErrors) > 0) {
            $io->error("Validation errors:");

            foreach ($userErrors as $error) {
                $io->writeln("User: {$error->getPropertyPath()} - {$error->getMessage()}");
            }

            return Command::FAILURE;
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        $io->success(self::SUCCESS_CREATE_ACCOUNT_MESSAGE);

        return Command::SUCCESS;
    }

    private function askAndValidate(
        $helper,
        InputInterface $input,
        OutputInterface $output,
        SymfonyStyle $io,
        string $questionText,
        string $property
    ): string
    {
        $entityClass = User::class;

        do {
            $question = new Question("$questionText: ");
            $answer = $helper->ask($input, $output, $question);

            $tempEntity = new $entityClass();
            $setter = 'set' . ucfirst($property);
            $tempEntity->$setter($answer);

            $violations = $this->validator->validateProperty($tempEntity, $property);
            if (count($violations) > 0) {
                foreach ($violations as $violation) {
                    $io->error($violation->getMessage());
                }
            }
        } while (count($violations) > 0);

        return $answer;
    }

    private function askPassword($helper, InputInterface $input, OutputInterface $output, SymfonyStyle $io): string
    {
        $passwordQuestion = new Question('Password: ');
        $passwordQuestion->setHidden(true);
        $passwordQuestion->setHiddenFallback(false);

        $confirmPasswordQuestion = new Question('Confirm Password: ');
        $confirmPasswordQuestion->setHidden(true);
        $confirmPasswordQuestion->setHiddenFallback(false);

        do {
            $password = $helper->ask($input, $output, $passwordQuestion);
            $confirmPassword = $helper->ask($input, $output, $confirmPasswordQuestion);

            if ($password !== $confirmPassword) {
                $io->error('Passwords do not match. Please try again.');
            }
        } while ($password !== $confirmPassword);

        return $password;
    }
}
