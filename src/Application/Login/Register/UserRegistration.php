<?php

declare(strict_types=1);

namespace App\Application\Login\Register;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class UserRegistration
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
    }

    /** @return User|array<string, string> */
    public function register(UserRegistrationDto $registration, string $role = User::ROLE_STUDENT): User|array
    {
        // Match the unique indexes, which also reserve identifiers on soft-deleted accounts.
        $connection = $this->entityManager->getConnection();
        $errors = [];

        if ($connection->fetchOne('SELECT 1 FROM user WHERE username = ?', [$registration->username]) !== false) {
            $errors['username'] = 'This username is already in use.';
        }

        if ($connection->fetchOne('SELECT 1 FROM user WHERE email = ?', [$registration->email]) !== false) {
            $errors['email'] = 'This email is already in use.';
        }

        if ($errors !== []) {
            return $errors;
        }

        $user = new User();
        $user->username = $registration->username;
        $user->email = $registration->email;
        $user->emailVerified = false;
        // Takes effect once the address is verified. Members can turn it off in account settings.
        $user->emailTwoFactorEnabled = true;
        $user->roles = [$role];
        $user->password = $this->passwordHasher->hashPassword($user, $registration->plainPassword);

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        return $user;
    }
}
