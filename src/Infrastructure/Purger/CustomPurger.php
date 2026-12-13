<?php

declare(strict_types=1);

namespace App\Infrastructure\Purger;

use Doctrine\Common\DataFixtures\Purger\ORMPurgerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Override;

class CustomPurger implements ORMPurgerInterface
{
    private EntityManagerInterface $entityManager;

    #[Override]
    public function setEntityManager(EntityManagerInterface $em): void
    {
        $this->entityManager = $em;
    }

    #[Override]
    public function purge(): void
    {
        $connection = $this->entityManager->getConnection();

        $tables = [
            'book',
            'work',
            'series',
            'publisher',
            'edition',
            'edition_work',
            'edition_group',
            'author_credit',
            'author_credit_set',
            'author',
            'alias',
            'alias_set_primary',
            'alias_set',
            'identifier',
            'identifier_set',
        ];
        foreach ($tables as $table) {
            $connection->executeStatement("DELETE FROM $table;");
            $connection->executeStatement("ALTER TABLE $table AUTO_INCREMENT = 1;");
        }
    }
}
