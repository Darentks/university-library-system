<?php

declare(strict_types=1);

namespace App\Application\User\Account\EditAccount;

use App\Application\User\Account\AccountController;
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
        private ResetPasswordRequestRepository $resetRequests,
        private UserPasswordHasherInterface $hasher,
    ) {
    }

    /** @return array<string, string> Form errors keyed by field name. */
    public function updateAccount(User $user, string $username, string $email): array
    {
        $usernameChanged = $username !== $user->username;
        $emailChanged = $email !== $user->email;
        if (!$usernameChanged && !$emailChanged) {
            return [];
        }

        $connection = $this->entityManager->getConnection();
        $errors = [];

        // Check the same rows as the unique indexes, including soft-deleted users.
        if ($usernameChanged && $connection->fetchOne(
            'SELECT 1 FROM user WHERE username = ? AND id <> ?',
            [$username, $user->id],
        ) !== false) {
            $errors['username'] = 'This username is already in use.';
        }
        if ($emailChanged && $connection->fetchOne(
            'SELECT 1 FROM user WHERE email = ? AND id <> ?',
            [$email, $user->id],
        ) !== false) {
            $errors['email'] = 'This email address is already in use.';
        }
        if ($errors !== []) {
            return $errors;
        }

        $previousUsername = $user->username;
        $previousEmailState = [
            $user->email,
            $user->emailVerified,
            $user->authCode,
        ];
        $user->username = $username;

        try {
            if ($emailChanged) {
                $user->email = $email;
                $user->emailVerified = false;
                $user->authCode = null;
                $this->resetRequests->removeRequests($user);
            }

            $this->entityManager->flush();
        } catch (UniqueConstraintViolationException $exception) {
            $user->username = $previousUsername;
            [
                $user->email,
                $user->emailVerified,
                $user->authCode,
            ] = $previousEmailState;

            throw $exception;
        }

        return [];
    }

    public function updateUsername(User $user, string $username): bool
    {
        try {
            return $this->updateAccount($user, $username, $user->email) === [];
        } catch (UniqueConstraintViolationException) {
            return false;
        }
    }

    public function updatePassword(User $user, AccountPasswordDto $details): bool
    {
        return $this->entityManager->wrapInTransaction(function () use ($user, $details): bool {
            $credentials = AccountController::credentialFingerprint($user);
            $this->entityManager->refresh($user, LockMode::PESSIMISTIC_WRITE);
            if ($user->isDeleted()
                || $credentials !== AccountController::credentialFingerprint($user)
                || !$this->hasher->isPasswordValid($user, $details->currentPassword)
            ) {
                return false;
            }

            $user->password = $this->hasher->hashPassword($user, $details->plainPassword);
            $user->authCode = null;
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
}
