<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow\Service;

use App\Application\Admin\Borrow\Strategy\LateFeeCalculator;
use App\Entity\Book;
use App\Entity\Borrow;
use App\Entity\LateFee;
use App\Entity\User;
use App\Repository\BorrowRepository;
use DateInterval;
use DateTimeImmutable;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;

final class BorrowService
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly BorrowRepository $borrowRepository,
        private readonly LateFeeCalculator $feeCalculator,
    ) {
    }

    public function borrowBook(
        User $user,
        Book $book,
        ?DateTimeImmutable $now = null
    ): Borrow {
        return $this->borrowBooks($user, [$book], $now)[0];
    }

    /**
     * @param list<Book> $books
     * @return non-empty-list<Borrow>
     */
    public function borrowBooks(
        User $user,
        array $books,
        ?DateTimeImmutable $now = null
    ): array {
        $now ??= new DateTimeImmutable();

        if (!$books || count($books) > 10) {
            throw new DomainException(
                'Select between 1 and 10 books.'
            );
        }

        $ids = array_map(
            static fn (Book $book) => $book->id,
            $books
        );

        if (count(array_unique($ids)) !== count($ids)) {
            throw new DomainException(
                'Duplicate book copies are not allowed.'
            );
        }

        return $this->em->wrapInTransaction(
            function () use ($user, $books, $now): array {
                $this->em->lock(
                    $user,
                    LockMode::PESSIMISTIC_WRITE
                );

                usort(
                    $books,
                    static fn (Book $a, Book $b) =>
                        $a->id <=> $b->id
                );

                foreach ($books as $book) {
                    $this->em->lock(
                        $book,
                        LockMode::PESSIMISTIC_WRITE
                    );

                    if (
                        $this->borrowRepository
                            ->findActiveByBook($book) !== null
                    ) {
                        throw new DomainException(
                            sprintf(
                                'Book #%d is currently unavailable.',
                                $book->id
                            )
                        );
                    }
                }

                $activeCount = $this->borrowRepository
                    ->countActiveByUser($user);

                $maxBorrows = $this->getMaxBorrowLimit($user);

                if ($activeCount + count($books) > $maxBorrows) {
                    throw new DomainException(
                        sprintf(
                            'Borrow limit reached. Only %d more books allowed.',
                            max(0, $maxBorrows - $activeCount)
                        )
                    );
                }

                $unpaidTotal = $this->getTotalUnpaidLateFeeForUser(
                    $user,
                    $now
                );

                if (LateFeeCalculator::toCents($unpaidTotal) > 0) {
                    throw new DomainException(
                        sprintf(
                            'Cannot borrow while unpaid late fees total RM %s.',
                            $unpaidTotal
                        )
                    );
                }

                $records = [];

                foreach ($books as $book) {
                    $borrow = new Borrow();
                    $borrow->user = $user;
                    $borrow->book = $book;
                    $borrow->dueAt = $this->computeDueDate(
                        $user,
                        $now
                    );
                    $borrow->returnedAt = null;

                    $this->em->persist($borrow);

                    $records[] = $borrow;
                }

                $this->em->flush();

                return $records;
            }
        );
    }

    public function extendBorrow(
        Borrow $currentBorrow,
        ?DateTimeImmutable $now = null
    ): Borrow {
        $now ??= new DateTimeImmutable();

        return $this->em->wrapInTransaction(
            function () use ($currentBorrow, $now): Borrow {
                $this->em->lock(
                    $currentBorrow->user,
                    LockMode::PESSIMISTIC_WRITE
                );

                $this->em->lock(
                    $currentBorrow->book,
                    LockMode::PESSIMISTIC_WRITE
                );

                $this->em->refresh($currentBorrow);

                if (!$currentBorrow->isActive()) {
                    throw new DomainException(
                        'Only active borrows can be extended.'
                    );
                }

                if ($currentBorrow->isOverdue($now)) {
                    throw new DomainException(
                        'Overdue borrows cannot be extended; please return and settle any late fee.'
                    );
                }

                $currentBorrow->returnedAt = $now;

                $extendedBorrow = new Borrow();
                $extendedBorrow->user = $currentBorrow->user;
                $extendedBorrow->book = $currentBorrow->book;
                $extendedBorrow->extendedFrom = $currentBorrow;
                $extendedBorrow->dueAt = $this->computeDueDate(
                    $currentBorrow->user,
                    $now
                );
                $extendedBorrow->returnedAt = null;

                $this->em->persist($extendedBorrow);
                $this->em->flush();

                return $extendedBorrow;
            }
        );
    }

    public function returnBook(
        Borrow $borrow,
        ?DateTimeImmutable $now = null
    ): Borrow {
        $now ??= new DateTimeImmutable();

        return $this->em->wrapInTransaction(
            function () use ($borrow, $now): Borrow {
                $this->em->lock(
                    $borrow->user,
                    LockMode::PESSIMISTIC_WRITE
                );

                $this->em->lock(
                    $borrow->book,
                    LockMode::PESSIMISTIC_WRITE
                );

                $this->em->refresh($borrow);

                if (!$borrow->isActive()) {
                    throw new DomainException(
                        'This borrow has already been returned.'
                    );
                }

                $borrow->returnedAt = $now;

                $this->em->flush();

                return $borrow;
            }
        );
    }

    public function recordLateFeeEntry(
        Borrow $borrow,
        string $amount,
        string $reason,
        ?DateTimeImmutable $asOf = null
    ): LateFee {
        $asOf ??= new DateTimeImmutable();

        return $this->em->wrapInTransaction(
            function () use (
                $borrow,
                $amount,
                $reason,
                $asOf
            ): LateFee {
                $entryCents = LateFeeCalculator::toCents($amount);

                if ($entryCents <= 0) {
                    throw new DomainException(
                        'Late fee entry amount must be greater than RM 0.00.'
                    );
                }

                $remainingCents = LateFeeCalculator::toCents(
                    $this->feeCalculator->calculateRemainingBalance(
                        $borrow,
                        $asOf
                    )
                );

                if ($entryCents > $remainingCents) {
                    throw new DomainException(
                        'Amount exceeds remaining late fee balance.'
                    );
                }

                $lateFee = new LateFee();
                $lateFee->borrow = $borrow;
                $lateFee->amount = number_format(
                    $entryCents / 100,
                    2,
                    '.',
                    ''
                );
                $lateFee->reason = trim($reason);

                $borrow->addLateFee($lateFee);

                $this->em->persist($lateFee);
                $this->em->flush();

                return $lateFee;
            }
        );
    }

    public function waiveRemainingLateFee(
        Borrow $borrow,
        string $reason = 'Waived by staff',
        ?DateTimeImmutable $asOf = null
    ): ?LateFee {
        $remaining = $this->feeCalculator
            ->calculateRemainingBalance($borrow, $asOf);

        if (LateFeeCalculator::toCents($remaining) <= 0) {
            return null;
        }

        return $this->recordLateFeeEntry(
            $borrow,
            $remaining,
            $reason,
            $asOf
        );
    }

    public function getTotalUnpaidLateFeeForUser(
        User $user,
        ?DateTimeImmutable $now = null
    ): string {
        $now ??= new DateTimeImmutable();

        $totalCents = 0;

        foreach (
            $this->borrowRepository
                ->findPotentiallyUnpaidOverdueByUser($user, $now)
            as $borrow
        ) {
            $totalCents += LateFeeCalculator::toCents(
                $this->feeCalculator->calculateRemainingBalance(
                    $borrow,
                    $now
                )
            );
        }

        return number_format(
            $totalCents / 100,
            2,
            '.',
            ''
        );
    }

    public function getMaxBorrowLimit(User $user): int
    {
        return in_array(
            'ROLE_LECTURER',
            $user->getRoles(),
            true
        ) ? 10 : 5;
    }

    public function computeDueDate(
        User $user,
        DateTimeImmutable $from
    ): DateTimeImmutable {
        return $from->add(
            new DateInterval(
                in_array(
                    'ROLE_LECTURER',
                    $user->getRoles(),
                    true
                ) ? 'P14D' : 'P7D'
            )
        );
    }
}
