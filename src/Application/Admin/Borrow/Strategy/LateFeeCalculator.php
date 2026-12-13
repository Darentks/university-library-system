<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow\Strategy;

use App\Entity\Borrow;
use App\Entity\User;
use DateTimeImmutable;
use LogicException;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;

final class LateFeeCalculator
{
    /**
     * @param iterable<LateFeeStrategyInterface> $strategies
     */
    public function __construct(
        #[AutowireIterator('app.borrow.late_fee_strategy')]
        private readonly iterable $strategies,
    ) {
    }

    public function calculateExpectedFee(Borrow $borrow, ?DateTimeImmutable $asOf = null): string
    {
        return $this->resolveStrategy($borrow->user)->calculateExpectedFee($borrow, $asOf);
    }

    public function calculateSettledFee(Borrow $borrow): string
    {
        return $borrow->getSettledLateFeeTotal();
    }

    public function calculateRemainingBalance(Borrow $borrow, ?DateTimeImmutable $asOf = null): string
    {
        $expectedCents = self::toCents($this->calculateExpectedFee($borrow, $asOf));
        $settledCents = self::toCents($this->calculateSettledFee($borrow));
        $remainingCents = max(0, $expectedCents - $settledCents);

        return number_format($remainingCents / 100, 2, '.', '');
    }

    public static function toCents(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    private function resolveStrategy(User $user): LateFeeStrategyInterface
    {
        foreach ($this->strategies as $strategy) {
            if ($strategy->supports($user)) {
                return $strategy;
            }
        }

        throw new LogicException('No late fee strategy matched the given user.');
    }
}
