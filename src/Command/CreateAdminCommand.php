<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Crée ou met à jour le compte administrateur du gérant.',
)]
class CreateAdminCommand
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'Adresse e-mail de l\'administrateur')]
        string $email,
        #[Argument(description: 'Mot de passe de l\'administrateur')]
        string $password,
    ): int {
        $normalizedEmail = mb_strtolower(trim($email));
        $user = $this->userRepository->findOneBy(['email' => $normalizedEmail]) ?? new User();

        $user->setEmail($normalizedEmail)
            ->setRoles(['ROLE_ADMIN'])
            ->setPassword($this->passwordHasher->hashPassword($user, $password));

        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Compte administrateur prêt pour %s.', $normalizedEmail));

        return Command::SUCCESS;
    }
}
