<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow\Strategy;

use App\Entity\User;
use DateTimeImmutable;
use App\Entity\Borrow;
use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;

#[AutoconfigureTag('app.borrow.late_fee_strategy')]
interface LateFeeStrategyInterface
{
    public function supports(User $user): bool;

    public function calculateExpectedFee(Borrow $borrow, ?DateTimeImmutable $asOf = null): string;
}
