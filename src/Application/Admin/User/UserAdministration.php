<?php

declare(strict_types=1);

namespace App\Application\Admin\User;

use App\Application\Login\Register\UserRegistration;
use App\Application\Login\Register\UserRegistrationDto;
use App\Application\User\Account\EditAccount\AccountDetailsUpdater;
use App\Entity\LibraryCard;
use App\Entity\User;
use App\Repository\ResetPasswordRequestRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Clock\Clock;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/** Administrative callers use the authorized UserAdministrationInterface. */
final readonly class UserAdministration
{
    public function __construct(
        private AccountDetailsUpdater $detailsUpdater,
        private UserRegistration $registration,
        private EntityManagerInterface $entityManager,
        private ResetPasswordRequestRepository $resetRequests,
    ) {
    }

    /** @return User|array<string, string> */
    public function create(UserRegistrationDto $details, string $role): User|array
    {
        return $this->registration->register($details, $role);
    }

    /** @return array<string, string> Form errors keyed by field name. */
    public function updateAccount(User $user, string $username, string $email): array
    {
        return $this->detailsUpdater->updateAccount($user, $username, $email);
    }

    public function changeRole(User $user, string $role): void
    {
        $user->roles = [$role];
        $this->entityManager->flush();
    }

    public function block(User $user): void
    {
        $this->requireAnotherAdmin($user);
        $user->setDeletedAt(\DateTime::createFromImmutable(Clock::get()->now()));
        $user->authCode = null;
        $this->resetRequests->removeRequests($user);
        $this->entityManager->flush();
    }

    public function restore(User $user): void
    {
        $user->setDeletedAt();
        $this->entityManager->flush();
    }

    public function deletePermanently(User $user): void
    {
        if (!$user->isDeleted()) {
            $this->requireAnotherAdmin($user);
        }

        // The database doesn't delete the library card with the user, so remove it first.
        // Its renewals are deleted with it.
        $this->entityManager->createQueryBuilder()
            ->delete(LibraryCard::class, 'card')
            ->where('card.user = :id')
            ->setParameter('id', $user->id)
            ->getQuery()
            ->execute();

        // A direct delete preserves database foreign-key restrictions that ORM
        // orphan removal could bypass by deleting related entities first.
        $this->entityManager->createQueryBuilder()
            ->delete(User::class, 'user')
            ->where('user.id = :id')
            ->setParameter('id', $user->id)
            ->getQuery()
            ->execute();

        $this->entityManager->detach($user);
    }

    private function requireAnotherAdmin(User $target): void
    {
        if (!in_array(User::ROLE_ADMIN, $target->getRoles(), true) || in_array(User::ROLE_STAFF, $target->getRoles(), true)) {
            return;
        }

        $otherAdmin = $this->entityManager->getConnection()->fetchOne(
            'SELECT id FROM user WHERE id <> ? AND deleted_at IS NULL AND JSON_CONTAINS(roles, ?) = 1 AND JSON_CONTAINS(roles, ?) = 0 ORDER BY id LIMIT 1 FOR UPDATE',
            [$target->id, json_encode(User::ROLE_ADMIN, JSON_THROW_ON_ERROR), json_encode(User::ROLE_STAFF, JSON_THROW_ON_ERROR)],
        );
        if ($otherAdmin === false) {
            throw new ConflictHttpException('At least one active Administrator must remain.');
        }
    }
}
