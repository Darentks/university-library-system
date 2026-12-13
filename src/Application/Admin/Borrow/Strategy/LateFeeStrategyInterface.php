<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow\Strategy;

use App\Entity\Borrow;
use App\Entity\User;
use DateTimeImmutable;

interface LateFeeStrategyInterface
{
    public function supports(User $user): bool;

    public function calculateExpectedFee(Borrow $borrow, ?DateTimeImmutable $asOf = null): string;
}
