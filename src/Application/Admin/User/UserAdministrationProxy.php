<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Application\Login\Register\UserRegistrationDto;
use App\Entity\User;
use App\Security\Voter\UserManagementVoter;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\DependencyInjection\Attribute\AsAlias;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

#[AsAlias(UserAdministrationInterface::class)]
final readonly class UserAdministrationProxy implements UserAdministrationInterface
{
    public function __construct(
        private UserAdministration $administration,
        private EntityManagerInterface $entityManager,
        private Security $security,
    ) {
    }

    #[\Override]
    public function create(UserRegistrationDto $details, string $role): User|array
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User || !$this->security->isGranted('IS_AUTHENTICATED_FULLY')) {
            throw new AccessDeniedException();
        }

        try {
            return $this->entityManager->getConnection()->transactional(function () use ($actor, $details, $role): User|array {
                $this->entityManager->refresh($actor, LockMode::PESSIMISTIC_WRITE);
                if (!$this->security->isGranted(UserManagementVoter::USER_CREATE)) {
                    throw new AccessDeniedException();
                }

                $isAdmin = $this->security->isGranted(UserManagementVoter::USER_ADMIN);
                if (!in_array($role, UserManagementVoter::visibleRoleChoices($isAdmin), true)) {
                    return ['role' => 'You cannot assign this role.'];
                }

                return $this->administration->create($details, $role);
            });
        } catch (UniqueConstraintViolationException) {
            return ['' => 'This username or email address is already in use.'];
        }
    }

    #[\Override]
    /** @return array<string, string> Form errors keyed by field name. */
    public function updateAccount(User $user, string $username, string $email): array
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User || !$this->security->isGranted('IS_AUTHENTICATED_FULLY')) {
            throw new AccessDeniedException();
        }

        try {
            return $this->entityManager->getConnection()->transactional(function () use ($actor, $user, $username, $email): array {
                // Lock both rows in ID order so two operators can edit each other safely.
                [$first, $second] = $actor->id <= $user->id ? [$actor, $user] : [$user, $actor];
                $this->entityManager->refresh($first, LockMode::PESSIMISTIC_WRITE);
                if ($first !== $second) {
                    $this->entityManager->refresh($second, LockMode::PESSIMISTIC_WRITE);
                }

                if (!$this->security->isGranted(UserManagementVoter::USER_EDIT, $user)) {
                    throw new AccessDeniedException();
                }

                return $this->administration->updateAccount($user, $username, $email);
            });
        } catch (UniqueConstraintViolationException) {
            return ['' => 'That username or email address was just taken. Choose another and try again.'];
        }
    }
}
