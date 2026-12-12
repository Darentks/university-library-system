<?php

declare(strict_types=1);

namespace App\Application\Login\Auth\TwoFactor;

use App\Entity\User;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Scheb\TwoFactorBundle\Security\Authentication\Exception\InvalidTwoFactorCodeException;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\EmailCodeEvents;
use Scheb\TwoFactorBundle\Security\TwoFactor\Event\TwoFactorCodeEvent;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final readonly class ConsumeEmailAuthenticationCode
{
    public function __construct(private EntityManagerInterface $entityManager)
    {
    }

    #[AsEventListener(event: EmailCodeEvents::VALID)]
    public function __invoke(TwoFactorCodeEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof User) {
            return;
        }

        $issuedRecord = $user->authCode;
        $consumed = $this->entityManager->wrapInTransaction(function () use ($user, $issuedRecord): bool {
            // The record includes an issuance nonce, even when two codes have the same digits.
            $currentUser = $this->entityManager->createQueryBuilder()
                ->select('u')
                ->from(User::class, 'u')
                ->where('u.id = :id AND u.deletedAt IS NULL')
                ->setParameter('id', $user->id)
                ->getQuery()
                ->setHint(Query::HINT_REFRESH, true)
                ->setLockMode(LockMode::PESSIMISTIC_WRITE)
                ->getOneOrNullResult();

            if ($currentUser === null || $currentUser->authCode !== $issuedRecord || $currentUser->getEmailAuthCode() === null) {
                return false;
            }

            $currentUser->authCode = null;

            return true;
        });

        if (!$consumed) {
            throw new InvalidTwoFactorCodeException();
        }
    }
}
