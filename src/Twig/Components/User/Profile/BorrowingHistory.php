<?php

declare(strict_types=1);

namespace App\Twig\Components\User\Profile;

use App\Application\User\CatalogueCovers;
use App\Entity\Borrow;
use App\Entity\User;
use App\Repository\BorrowRepository;
use DateTimeInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

/** Books the member has returned. Current loans are on the My Borrows page. */
#[AsTwigComponent]
final class BorrowingHistory
{
    /** @var list<Borrow> Latest return first. */
    public array $borrows = [];

    /** @var array<int, ?string> Cover URLs by edition ID. */
    public array $covers = [];

    public function __construct(
        private readonly BorrowRepository $borrowRepository,
        private readonly CatalogueCovers $catalogueCovers,
    ) {
    }

    public function mount(User $user): void
    {
        $records = $this->borrowRepository->findHistoryByUser($user);
        // Extending a loan closes the old record and opens a new one, so the old record is not a return.
        $extended = array_map(static fn (Borrow $borrow): ?Borrow => $borrow->extendedFrom, $records);
        $returned = array_filter(
            $records,
            static fn (Borrow $borrow): bool => $borrow->isReturned() && !in_array($borrow, $extended, true),
        );
        usort($returned, static fn (Borrow $a, Borrow $b): int => $b->returnedAt <=> $a->returnedAt);

        $this->borrows = $returned;
        $this->covers = $this->catalogueCovers->forEditions(array_values(array_unique(array_map(
            static fn (Borrow $borrow): int => (int) $borrow->book->edition->id,
            $returned,
        ))));
    }

    /** The day the member first borrowed the book, before any extensions. */
    public function firstBorrowedAt(Borrow $borrow): DateTimeInterface
    {
        while ($borrow->extendedFrom !== null) {
            $borrow = $borrow->extendedFrom;
        }

        return $borrow->borrowedAt;
    }
}
