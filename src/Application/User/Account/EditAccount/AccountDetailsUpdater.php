<?php

declare(strict_types=1);

namespace App\Application\User\Account\EditAccount;

use App\Entity\User;
use App\Repository\ResetPasswordRequestRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final readonly class AccountDetailsUpdater
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserPasswordHasherInterface $hasher,
        private ResetPasswordRequestRepository $resetRequests,
    ) {
    }

    public function updatePassword(User $user, AccountPasswordDto $details): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($user, $details): bool {
            $this->entityManager->refresh($user, LockMode::PESSIMISTIC_WRITE);
            if (!$this->hasher->isPasswordValid($user, $details->currentPassword)) {
                return false;
            }

            $user->password = $this->hasher->hashPassword($user, $details->plainPassword);
            $user->authCode = null;
            $user->clearPendingEmail();
            $this->resetRequests->removeRequests($user);

            return true;
        });
    }

    public function updateEmailTwoFactor(User $user, EmailTwoFactorPreferenceDto $preference): ?string
    {
        return $this->entityManager->wrapInTransaction(function () use ($user, $preference): ?string {
            $this->entityManager->refresh($user, LockMode::PESSIMISTIC_WRITE);
            if (!$preference->enabled && !$this->hasher->isPasswordValid($user, $preference->currentPassword)) {
                return 'Your password changed. Sign in and try again with your new password.';
            }

            if ($preference->enabled && !$user->emailVerified) {
                return 'Verify your email before enabling 2FA.';
            }

            $user->emailTwoFactorEnabled = $preference->enabled;
            $user->authCode = null;

            return null;
        });
    }

    public function updateUsername(User $user, string $username): bool
    {
        $existingUser = $this->entityManager->getRepository(User::class)->findOneBy(['username' => $username]);
        if ($existingUser !== null && $existingUser->id !== $user->id) {
            return false;
        }

        $previousUsername = $user->username;
        $user->username = $username;

        try {
            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException) {
            $user->username = $previousUsername;

            return false;
        }

        return true;
    }
}
