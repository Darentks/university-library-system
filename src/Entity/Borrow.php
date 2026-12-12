<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Borrow\BorrowStatus;
use App\Repository\BorrowRepository;
use DateTime;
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
    public DateTimeImmutable $dueAt;

    #[ORM\Column(nullable: true)]
    public ?DateTimeImmutable $returnedAt = null;

    #[ORM\OneToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(name: 'extended_from_id', referencedColumnName: 'id', nullable: true, onDelete: 'SET NULL')]
    public ?self $extendedFrom = null;

    #[ORM\Column(nullable: true)]
    public ?DateTimeImmutable $pendingReminderSentAt = null;

    #[ORM\Column(nullable: true)]
    public ?DateTimeImmutable $lastOverdueReminderSentAt = null;

    /** @var Collection<int, LateFee> */
    #[ORM\OneToMany(targetEntity: LateFee::class, mappedBy: 'borrow', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['createdAt' => 'ASC'])]
    public Collection $lateFees;

    public DateTime $borrowedAt { get => $this->createdAt;  }

    public function __construct(?int $id = null)
    {
        $this->id = $id;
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

    /**
     * Note: Very query-heavy (potential N+1 queries) when walking lazy-loaded
     * `extendedFrom` links unless joined/fetched eagerly in the query
     */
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
        if ($this->returnedAt !== null) {
            return $this->returnedAt > $this->dueAt;
        }

        $reference = $asOf ?? new DateTimeImmutable();

        return $reference > $this->dueAt;
    }

    public function getDaysOverdue(?DateTimeImmutable $asOf = null): int
    {
        $reference = $this->returnedAt ?? ($asOf ?? new DateTimeImmutable());

        if ($reference <= $this->dueAt) {
            return 0;
        }

        return (int) $this->dueAt->diff($reference)->days;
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
        $totalCents = $this->lateFees->reduce(fn (int $carry, LateFee $fee) => $carry + (int) round(((float)$fee->amount) * 100), 0);
        return number_format($totalCents / 100, 2, '.', '');
    }
}
