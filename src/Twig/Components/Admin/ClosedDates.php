<?php

declare(strict_types=1);

namespace App\Twig\Components\Admin;

use App\Security\Voter\UserManagementVoter;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
#[IsGranted('IS_AUTHENTICATED_FULLY')]
#[IsGranted(UserManagementVoter::ADMIN_AREA_ACCESS)]
final class ClosedDates
{
    use DefaultActionTrait;

    #[LiveProp]
    public string $fieldName;

    /** @var array<int, string> */
    #[LiveProp(writable: true)]
    public array $dates = [];

    #[LiveAction]
    public function addDate(): void
    {
        $this->dates[] = '';
    }

    #[LiveAction]
    public function removeDate(#[LiveArg] int $index): void
    {
        unset($this->dates[$index]);
    }
}
