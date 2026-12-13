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

final class BookDataLoader extends Fixture implements DependentFixtureInterface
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
        for ($i = 0; $i < 300; $i++) {
            $book = new Book();
            $book->shelfLocation =  $this->getRandomLocation();
            $book->edition = $manager->getReference(Edition::class, $edition_ids[array_rand($edition_ids)]);
            $book->condition = $manager->getReference(BookCondition::class, $condition_ids[array_rand($condition_ids)]);

            $manager->persist($book);
        }

        $manager->flush();
    }

    public function getRandomLocation(): string {
        $codes = str_split('ABCDEFGHIJKLMNOPQRSTUVWXYZ');
        $i = array_rand($codes, 2);
        return $codes[$i[0]] . $codes[$i[1]] . '-' . rand(1, 99);
    }
}
