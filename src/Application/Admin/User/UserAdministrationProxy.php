<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Application\Login\Register\UserRegistrationDto;
use App\Entity\User;
use App\Security\Voter\UserManagementVoter;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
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

    #[\Override]
    public function changeRole(User $user, string $role): void
    {
        $this->authorized(UserManagementVoter::USER_CHANGE_ROLE, $user, function () use ($user, $role): void {
            $isAdmin = $this->security->isGranted(UserManagementVoter::USER_ADMIN);
            if (!in_array($role, UserManagementVoter::visibleRoleChoices($isAdmin), true)) {
                throw new AccessDeniedException();
            }

            $this->administration->changeRole($user, $role);
        });
    }

    #[\Override]
    public function block(User $user): void
    {
        $this->authorized(UserManagementVoter::USER_BLOCK, $user, fn () => $this->administration->block($user));
    }

    #[\Override]
    public function restore(User $user): void
    {
        $this->authorized(UserManagementVoter::USER_RESTORE, $user, fn () => $this->administration->restore($user));
    }

    #[\Override]
    public function deletePermanently(User $user): void
    {
        $this->authorized(UserManagementVoter::USER_DELETE, $user, fn () => $this->administration->deletePermanently($user));
    }

    /** @param callable(): void $operation */
    private function authorized(string $attribute, User $target, callable $operation): void
    {
        $actor = $this->security->getUser();
        if (!$actor instanceof User || !$this->security->isGranted('IS_AUTHENTICATED_FULLY')) {
            throw new AccessDeniedException();
        }

        $connection = $this->entityManager->getConnection();
        $connection->transactional(function () use ($connection, $actor, $target, $attribute, $operation): void {
            // These operations can change which accounts are active Admins, so run them one at a time.
            $connection->fetchOne('SELECT id FROM user ORDER BY id LIMIT 1 FOR UPDATE');

            $ids = array_values(array_unique([$actor->id, $target->id]));
            $accounts = $this->entityManager
                ->createQuery('SELECT account FROM '.User::class.' account WHERE account.id IN (:ids) ORDER BY account.id')
                ->setParameter('ids', $ids)
                ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                ->setHint(Query::HINT_REFRESH, true)
                ->getResult();

            if (count($accounts) !== count($ids) || !$this->security->isGranted($attribute, $target)) {
                throw new AccessDeniedException();
            }

            $operation();
        });
    }
}
