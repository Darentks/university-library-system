<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Facility;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<Facility> */
final class FacilityRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Facility::class);
    }

    /** @return list<Facility> */
    public function listForAdmin(): array
    {
        return $this->createQueryBuilder('f')
            ->addSelect('t')->join('f.type', 't')
            ->where('f.deletedAt IS NULL')
            ->orderBy('f.name', 'ASC')->addOrderBy('f.id', 'ASC')
            ->getQuery()->getResult();
    }

    public function findListed(int $id): ?Facility
    {
        return $this->findOneBy(['id' => $id, 'deletedAt' => null]);
    }
}
