<?php

declare(strict_types=1);

namespace App\Application\Admin\Facility;

use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Symfony\UX\LiveComponent\Attribute\LiveArg;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent('Admin:ClosedDates', template: 'admin/facility/closed_dates.html.twig')]
#[IsGranted('ROLE_ADMIN')]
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
