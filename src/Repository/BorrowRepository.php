<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Book;
use App\Entity\Borrow;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Borrow>
 */
class BorrowRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Borrow::class);
    }

    public function countActiveByUser(User $user): int
    {
        return (int) $this->createQueryBuilder('b')
            ->select('COUNT(b.id)')
            ->where('b.user = :user')
            ->andWhere('b.returnedAt IS NULL')
            ->setParameter('user', $user, User::class)
            ->getQuery()
            ->getSingleScalarResult();
    }

    /**
     * @return list<Borrow>
     */
    public function findActiveByUser(User $user): array
    {
        /** @var list<Borrow> */
        return $this->createQueryBuilder('b')
            ->where('b.user = :user')
            ->andWhere('b.returnedAt IS NULL')
            ->setParameter('user', $user, User::class)
            ->orderBy('b.dueAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    public function findActiveByBook(Book $book): ?Borrow
    {
        /** @var ?Borrow */
        return $this->createQueryBuilder('b')
            ->where('b.book = :book')
            ->andWhere('b.returnedAt IS NULL')
            ->setParameter('book', $book, Book::class)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return list<Borrow>
     */
    public function findPendingRemindersDueBefore(DateTimeImmutable $threshold, DateTimeImmutable $now): array
    {
        /** @var list<Borrow> */
        return $this->createQueryBuilder('b')
            ->where('b.returnedAt IS NULL')
            ->andWhere('b.pendingReminderSentAt IS NULL')
            ->andWhere('b.dueAt > :now')
            ->andWhere('b.dueAt <= :threshold')
            ->setParameter('now', $now, DateTimeImmutable::class)
            ->setParameter('threshold', $threshold, DateTimeImmutable::class)
            ->orderBy('b.dueAt', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * @return list<Borrow>
     */
    public function findOverdue(DateTimeImmutable $now): array
    {
        /** @var list<Borrow> */
        return $this->createQueryBuilder('b')
            ->where('b.returnedAt IS NULL')
            ->andWhere('b.dueAt < :now')
            ->setParameter('now', $now, DateTimeImmutable::class)
            ->orderBy('b.dueAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
