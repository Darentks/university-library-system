<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures;

use App\Entity\Book;
use App\Entity\Book\BookCondition;
use App\Entity\Book\Edition;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\ORM\EntityManager;
use Doctrine\Persistence\ObjectManager;
use Override;

class BookDataLoader extends Fixture implements DependentFixtureInterface
{
    #[Override]
    public function getDependencies(): array
    {
        return [
            EditionDataLoader::class,
        ];
    }

    #[Override]
    public function load(ObjectManager $manager): void
    {
        assert(is_a($manager, EntityManager::class));
        $connection = $manager->getConnection();
        $edition_ids = $connection->executeQuery('select id from edition')
            ->fetchFirstColumn();
        $condition_ids = $connection->executeQuery('select id from book_condition where id != 7 or id != 6')
            ->fetchFirstColumn();
        print(count($edition_ids));
        print("\n");
        print(count($condition_ids));
        for ($i = 0; $i < 300; $i++) {
            $book = new Book();
            $book->shelfLocation = join(array_rand(str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ'), 2)) . '-' . rand(1, 99);
            $book->edition = $manager->getReference(Edition::class, array_rand($edition_ids));
            $book->condition = $manager->getReference(BookCondition::class, array_rand($condition_ids));

            $manager->persist($book);
        }

        $manager->flush();
    }
}
