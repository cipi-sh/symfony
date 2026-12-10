<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:user:password', description: 'Set a new password for an admin user')]
final class UserPasswordCommand
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'The email address the user signs in with')] string $email,
        #[Option(description: 'The new password (without it, the command asks for it)')] ?string $password = null,
    ): int {
        $user = $this->users->findOneByEmail($email);

        if (!$user) {
            $io->error("No user signs in with {$email}.");

            return Command::FAILURE;
        }

        $password ??= $io->askHidden('New password');

        if (!$password) {
            $io->error('The password cannot be empty.');

            return Command::FAILURE;
        }

        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->entityManager->flush();

        $io->success("Password of {$user->getEmail()} updated.");

        return Command::SUCCESS;
    }
}
