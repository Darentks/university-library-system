<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow\Strategy;

use App\Entity\Borrow;
use App\Entity\User;
use DateTimeImmutable;
use Override;
use Symfony\Component\DependencyInjection\Attribute\AsTaggedItem;

#[AsTaggedItem('app.borrow.late_fee_strategy', priority: 10)]
final class StudentDailyLateFeeStrategy implements LateFeeStrategyInterface
{
    private const int CENTS_PER_DAY = 50; // RM 0.50 per overdue day

    #[Override]
    public function supports(User $user): bool
    {
        return in_array('ROLE_STUDENT', $user->getRoles(), true);
    }

    #[Override]
    public function calculateExpectedFee(Borrow $borrow, ?DateTimeImmutable $asOf = null): string
    {
        $daysOverdue = $borrow->getDaysOverdue($asOf);
        if ($daysOverdue <= 0) {
            return '0.00';
        }

        return number_format(($daysOverdue * self::CENTS_PER_DAY) / 100, 2, '.', '');
    }
}
