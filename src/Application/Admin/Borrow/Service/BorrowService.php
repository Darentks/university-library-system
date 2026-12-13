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

    public function borrowBook(User $user, Book $book, ?DateTimeImmutable $now = null): Borrow
    {
        $now ??= new DateTimeImmutable();

        return $this->em->wrapInTransaction(function () use ($user, $book, $now): Borrow {
            if ($this->borrowRepository->findActiveByBook($book) !== null) {
                throw new DomainException('Book is currently borrowed and unavailable.');
            }

            $activeCount = $this->borrowRepository->countActiveByUser($user);
            $maxBorrows = $this->getMaxBorrowLimit($user);
            if ($activeCount >= $maxBorrows) {
                throw new DomainException(sprintf('Borrow limit reached (%d/%d).', $activeCount, $maxBorrows));
            }

            $unpaidTotal = $this->getTotalUnpaidLateFeeForUser($user, $now);
            if (LateFeeCalculator::toCents($unpaidTotal) > 0) {
                throw new DomainException(sprintf('Cannot borrow while unpaid late fees total RM %s.', $unpaidTotal));
            }

            $borrow = new Borrow();
            $borrow->user = $user;
            $borrow->book = $book;
            $borrow->dueAt = $this->computeDueDate($user, $now);
            $borrow->returnedAt = null;

            $this->em->persist($borrow);
            $this->em->flush();

            return $borrow;
        });
    }

    public function extendBorrow(Borrow $currentBorrow, ?DateTimeImmutable $now = null): Borrow
    {
        $now ??= new DateTimeImmutable();

        return $this->em->wrapInTransaction(function () use ($currentBorrow, $now): Borrow {
            if (!$currentBorrow->isActive()) {
                throw new DomainException('Only active borrows can be extended.');
            }

            if ($currentBorrow->isOverdue($now)) {
                throw new DomainException('Overdue borrows cannot be extended; please return and settle any late fee.');
            }

            $currentBorrow->returnedAt = $now;

            $extendedBorrow = new Borrow();
            $extendedBorrow->user = $currentBorrow->user;
            $extendedBorrow->book = $currentBorrow->book;
            $extendedBorrow->extendedFrom = $currentBorrow;
            $extendedBorrow->dueAt = $this->computeDueDate($currentBorrow->user, $now);
            $extendedBorrow->returnedAt = null;

            $this->em->persist($extendedBorrow);
            $this->em->flush();

            return $extendedBorrow;
        });
    }

    public function returnBook(Borrow $borrow, ?DateTimeImmutable $now = null): Borrow
    {
        $now ??= new DateTimeImmutable();

        return $this->em->wrapInTransaction(function () use ($borrow, $now): Borrow {
            if (!$borrow->isActive()) {
                throw new DomainException('This borrow has already been returned.');
            }

            $borrow->returnedAt = $now;
            $this->em->flush();

            return $borrow;
        });
    }

    public function recordLateFeeEntry(Borrow $borrow, string $amount, string $reason, ?DateTimeImmutable $asOf = null): LateFee
    {
        $asOf ??= new DateTimeImmutable();

        return $this->em->wrapInTransaction(function () use ($borrow, $amount, $reason, $asOf): LateFee {
            $entryCents = LateFeeCalculator::toCents($amount);
            if ($entryCents <= 0) {
                throw new DomainException('Late fee entry amount must be greater than RM 0.00.');
            }

            $remainingCents = LateFeeCalculator::toCents(
                $this->feeCalculator->calculateRemainingBalance($borrow, $asOf)
            );
            if ($entryCents > $remainingCents) {
                throw new DomainException('Amount exceeds remaining late fee balance.');
            }

            $lateFee = new LateFee();
            $lateFee->borrow = $borrow;
            $lateFee->amount = number_format($entryCents / 100, 2, '.', '');
            $lateFee->reason = trim($reason);

            $borrow->addLateFee($lateFee);
            $this->em->persist($lateFee);
            $this->em->flush();

            return $lateFee;
        });
    }

    public function waiveRemainingLateFee(Borrow $borrow, string $reason = 'Waived by staff', ?DateTimeImmutable $asOf = null): ?LateFee
    {
        $remaining = $this->feeCalculator->calculateRemainingBalance($borrow, $asOf);
        if (LateFeeCalculator::toCents($remaining) <= 0) {
            return null;
        }

        return $this->recordLateFeeEntry($borrow, $remaining, $reason, $asOf);
    }

    public function getTotalUnpaidLateFeeForUser(User $user, ?DateTimeImmutable $now = null): string
    {
        $now ??= new DateTimeImmutable();
        $borrows = $this->borrowRepository->findPotentiallyUnpaidOverdueByUser($user, $now);

        $totalCents = 0;
        foreach ($borrows as $borrow) {
            $totalCents += LateFeeCalculator::toCents(
                $this->feeCalculator->calculateRemainingBalance($borrow, $now)
            );
        }

        return number_format($totalCents / 100, 2, '.', '');
    }

    public function getMaxBorrowLimit(User $user): int
    {
        return in_array('ROLE_LECTURER', $user->getRoles(), true) ? 10 : 5;
    }

    public function computeDueDate(User $user, DateTimeImmutable $from): DateTimeImmutable
    {
        $interval = in_array('ROLE_LECTURER', $user->getRoles(), true)
            ? new DateInterval('P14D')
            : new DateInterval('P7D');

        return $from->add($interval);
    }
}
