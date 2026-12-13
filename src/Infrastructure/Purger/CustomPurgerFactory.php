<?php

declare(strict_types=1);

namespace App\Infrastructure\Purger;


use Doctrine\Bundle\FixturesBundle\Purger\PurgerFactory;
use Doctrine\ORM\EntityManagerInterface;
use Override;

/**
 * @template-implements PurgerFactory<CustomPurger>
 */
class CustomPurgerFactory implements PurgerFactory
{
    #[Override]
    public function createForEntityManager(?string $emName, EntityManagerInterface $em, array $excluded = [], bool $purgeWithTruncate = false): CustomPurger
    {
        return new CustomPurger();
    }
}
