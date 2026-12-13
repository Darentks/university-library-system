<?php

declare(strict_types=1);

namespace App\Twig\Components\User;

use App\Application\User\SavedBooks;
use App\Entity\User;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class WishlistStar
{
    use DefaultActionTrait;

    #[LiveProp]
    public int $editionId;

    #[LiveProp]
    public string $title;

    #[LiveProp]
    public bool $saved = false;

    /** @var array{from?: string, q?: ?string, page?: ?int, category?: ?int} */
    #[LiveProp]
    public array $returnParameters = [];

    public bool $unavailable = false;

    #[LiveAction]
    #[IsGranted('ROLE_USER')]
    public function toggle(#[CurrentUser] User $member, SavedBooks $savedBooks): void
    {
        $save = !$this->saved;
        $this->unavailable = !$savedBooks->update($member, $this->editionId, $save);
        if (!$this->unavailable) {
            $this->saved = $save;
        }
    }
}
