<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures;

use App\Entity\Book;
use App\Entity\Borrow;
use App\Entity\LateFee;
use App\Entity\User;
use DateTimeImmutable;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Override;
use RuntimeException;

/**
 * @api
 */
final class BorrowDataLoader extends Fixture implements DependentFixtureInterface
{
    /**
     * @return list<class-string<Fixture>>
     */
    #[Override]
    public function getDependencies(): array
    {
        return [
            UserDataLoader::class,
            BookDataLoader::class,
        ];
    }

    #[Override]
    public function load(ObjectManager $manager): void
    {
        /** @var list<User> $users */
        $users = $manager->getRepository(User::class)->findAll();

        if ($users === []) {
            throw new RuntimeException(
                'No existing User records found. Load user fixtures or seed users first.'
            );
        }

        $borrowers = array_values(array_filter(
            $users,
            static fn (User $user): bool =>
                in_array('ROLE_STUDENT', $user->getRoles(), true)
                || in_array('ROLE_LECTURER', $user->getRoles(), true)
        ));

        if ($borrowers === []) {
            throw new RuntimeException(
                'No users with ROLE_STUDENT or ROLE_LECTURER found.'
            );
        }

        /** @var list<Book> $books */
        $books = $manager->getRepository(Book::class)->findAll();

        if ($books === []) {
            throw new RuntimeException(
                'No existing Book records found. Load book fixtures or seed books first.'
            );
        }

        $now = new DateTimeImmutable();
        $bookCount = count($books);
        $bookCursor = 0;

        $nextBook = static function () use (
            $books,
            $bookCount,
            &$bookCursor
        ): Book {
            $book = $books[$bookCursor % $bookCount];
            ++$bookCursor;

            return $book;
        };

        foreach ($borrowers as $index => $user) {
            $isLecturer = in_array(
                'ROLE_LECTURER',
                $user->getRoles(),
                true
            );

            // 1. Returned historical borrow
            // Alternates between on-time and overdue with full waiver.
            if ($index % 2 === 0) {
                $returnedOnTime = new Borrow();
                $returnedOnTime->user = $user;
                $returnedOnTime->book = $nextBook();
                $returnedOnTime->dueAt = $now->modify('-3 days');
                $returnedOnTime->returnedAt = $now->modify('-4 days');

                $manager->persist($returnedOnTime);
            } else {
                $returnedWaived = new Borrow();
                $returnedWaived->user = $user;
                $returnedWaived->book = $nextBook();
                $returnedWaived->dueAt = $now->modify('-6 days');
                $returnedWaived->returnedAt = $now->modify('-2 days');

                $waiver = new LateFee();
                $waiver->borrow = $returnedWaived;
                $waiver->amount = $isLecturer ? '7.00' : '2.00';
                $waiver->reason = 'Waived by staff';

                $returnedWaived->addLateFee($waiver);

                $manager->persist($waiver);
                $manager->persist($returnedWaived);
            }

            // 2. Active borrow
            // Rotates between normal active, due-soon and extended chain.
            $scenario = $index % 3;

            if ($scenario === 0) {
                $active = new Borrow();
                $active->user = $user;
                $active->book = $nextBook();
                $active->dueAt = $now->modify('+5 days');

                $manager->persist($active);
            } elseif ($scenario === 1) {
                $dueSoon = new Borrow();
                $dueSoon->user = $user;
                $dueSoon->book = $nextBook();
                $dueSoon->dueAt = $now->modify('+1 day');

                $manager->persist($dueSoon);
            } else {
                $bookForExtension = $nextBook();

                $original = new Borrow();
                $original->user = $user;
                $original->book = $bookForExtension;
                $original->dueAt = $now->modify('+1 day');
                $original->returnedAt = $now->modify('-1 day');

                $manager->persist($original);

                $extended = new Borrow();
                $extended->user = $user;
                $extended->book = $bookForExtension;
                $extended->extendedFrom = $original;
                $extended->dueAt = $now->modify('+6 days');

                $manager->persist($extended);
            }

            // 3. Active overdue borrow
            // Exercises StudentDaily and LecturerWeekly strategies.
            // Overdue duration ranges from 2 to 11 days.
            $overdueDays = ($index % 10) + 2;

            $overdue = new Borrow();
            $overdue->user = $user;
            $overdue->book = $nextBook();
            $overdue->dueAt = $now->modify(
                sprintf('-%d days', $overdueDays)
            );

            // Add a partial payment on every other borrower's
            // overdue borrow.
            if ($index % 2 === 0) {
                $partial = new LateFee();
                $partial->borrow = $overdue;
                $partial->amount = $isLecturer ? '3.50' : '0.50';
                $partial->reason = 'Partial counter payment';

                $overdue->addLateFee($partial);

                $manager->persist($partial);
            }

            $manager->persist($overdue);
        }

        $manager->flush();
    }
}
