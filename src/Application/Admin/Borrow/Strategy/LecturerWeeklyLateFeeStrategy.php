<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow\Strategy;

use App\Entity\Borrow;
use App\Entity\User;
use DateTimeImmutable;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem('app.borrow.late_fee_strategy', priority: 20)]
final class LecturerWeeklyLateFeeStrategy implements LateFeeStrategyInterface
{
    private const int CENTS_PER_WEEK = 700; // RM 7.00 per overdue week starting day 1

    #[Override]
    public function supports(User $user): bool
    {
        return in_array('ROLE_LECTURER', $user->getRoles(), true);
    }

    #[Override]
    public function calculateExpectedFee(Borrow $borrow, ?DateTimeImmutable $asOf = null): string
    {
        $daysOverdue = $borrow->getDaysOverdue($asOf);
        if ($daysOverdue <= 0) {
            return '0.00';
        }

        $overdueWeeks = intdiv($daysOverdue - 1, 7) + 1;

        return number_format(($overdueWeeks * self::CENTS_PER_WEEK) / 100, 2, '.', '');
    }
}
