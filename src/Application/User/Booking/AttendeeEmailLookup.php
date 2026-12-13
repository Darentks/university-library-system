<?php

declare(strict_types=1);

namespace App\Application\User\Booking;

use App\Entity\User;
use Doctrine\DBAL\ArrayParameterType;
use Doctrine\ORM\EntityManagerInterface;

final readonly class AttendeeEmailLookup
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** @param list<string> $emails */
    public function allRegistered(array $emails): bool
    {
        if ($emails === []) {
            return true;
        }

        $addresses = array_values(array_unique(array_map('strtolower', $emails)));
        $count = $this->em->createQueryBuilder()
            ->select('COUNT(DISTINCT attendee.email)')
            ->from(User::class, 'attendee')
            ->where('attendee.email IN (:emails)')
            ->andWhere('attendee.deletedAt IS NULL')
            ->setParameter('emails', $addresses, ArrayParameterType::STRING)
            ->getQuery()
            ->getSingleScalarResult();

        return (int) $count === count($addresses);
    }
}
