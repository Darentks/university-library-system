<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Borrow\BorrowStatus;
use App\Repository\BorrowRepository;
use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: BorrowRepository::class)]
class Borrow
{
    use SoftDeleteableEntity;
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id;

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'borrows')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\ManyToOne(targetEntity: Book::class, inversedBy: 'borrows')]
    #[ORM\JoinColumn(name: 'book_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public Book $book;

    #[ORM\Column]
    public DateTimeImmutable $borrowedAt;

    #[ORM\Column]
    public DateTimeImmutable $dueAt;

    #[ORM\Column(nullable: true)]
    public ?DateTimeImmutable $returnedAt = null;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(name: 'extended_from_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    public ?Borrow $extendedFrom = null;

    #[ORM\Column(nullable: true)]
    public ?DateTimeImmutable $pendingReminderSentAt = null;

    #[ORM\Column(nullable: true)]
    public ?DateTimeImmutable $lastOverdueReminderSentAt = null;

    /** @var Collection<int, LateFee> */
    #[ORM\OneToMany(targetEntity: LateFee::class, mappedBy: 'borrow', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    public Collection $lateFees;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
        $this->borrowedAt = new DateTimeImmutable();
        $this->lateFees = new ArrayCollection();
    }

    public function isReturned(): bool
    {
        return $this->returnedAt !== null;
    }

    public function isActive(): bool
    {
        return $this->returnedAt === null;
    }

    public function isExtension(): bool
    {
        return $this->extendedFrom !== null;
    }

    public function getExtensionCount(): int
    {
        $count = 0;
        $cursor = $this->extendedFrom;

        while ($cursor !== null) {
            ++$count;
            $cursor = $cursor->extendedFrom;
        }

        return $count;
    }

    public function getStatus(?DateTimeImmutable $asOf = null): BorrowStatus
    {
        if ($this->returnedAt !== null) {
            return BorrowStatus::Returned;
        }

        if ($this->isOverdue($asOf)) {
            return BorrowStatus::Overdue;
        }

        if ($this->extendedFrom !== null) {
            return BorrowStatus::Extended;
        }

        return BorrowStatus::Borrowed;
    }

    public function isOverdue(?DateTimeImmutable $asOf = null): bool
    {
        $reference = $this->returnedAt ?? $asOf ?? new DateTimeImmutable();

        return $reference > $this->dueAt;
    }

    public function getDaysOverdue(?DateTimeImmutable $asOf = null): int
    {
        $reference = $this->returnedAt ?? $asOf ?? new DateTimeImmutable();
        if ($reference <= $this->dueAt) {
            return 0;
        }

        $dueDate = $this->dueAt->setTime(0, 0);
        $referenceDate = $reference->setTime(0, 0);
        $days = (int) $dueDate->diff($referenceDate)->days;

        return max(1, $days);
    }

    public function addLateFee(LateFee $lateFee): void
    {
        if (!$this->lateFees->contains($lateFee)) {
            $lateFee->borrow = $this;
            $this->lateFees->add($lateFee);
        }
    }

    public function getSettledLateFeeTotal(): string
    {
        $totalCents = 0;
        foreach ($this->lateFees as $lateFee) {
            $totalCents += (int) round((float) $lateFee->amount * 100);
        }

        return number_format($totalCents / 100, 2, '.', '');
    }
}
