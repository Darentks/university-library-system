<?php

declare(strict_types=1);

namespace App\Twig\Components\User\Profile;

use App\Application\User\CatalogueCovers;
use App\Entity\Borrow;
use App\Entity\User;
use App\Repository\BorrowRepository;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent]
final class BorrowingHistory
{
    /** @var list<Borrow> */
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
        $this->borrows = $this->borrowRepository->findHistoryByUser($user);
        $this->covers = $this->catalogueCovers->forEditions(array_values(array_unique(array_map(
            static fn (Borrow $borrow): int => (int) $borrow->book->edition->id,
            $this->borrows,
        ))));
    }
}
