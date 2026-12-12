<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\LateFee;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<LateFee>
 */
class LateFeeRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, LateFee::class);
    }

    /**
     * @return list<LateFee>
     */
    public function findByUser(User $user): array
    {
        /** @var list<LateFee> */
        return $this->createQueryBuilder('lf')
            ->join('lf.borrow', 'b')
            ->where('b.user = :user')
            ->setParameter('user', $user, User::class)
            ->orderBy('lf.createdAt', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
