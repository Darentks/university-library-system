<?php

declare(strict_types=1);

namespace App\Entity\Borrow;

enum BorrowStatus: string
{
    case Borrowed = 'borrowed';
    case Extended = 'extended';
    case Overdue = 'overdue';
    case Returned = 'returned';

    public function isActive(): bool
    {
        return $this !== self::Returned;
    }

    public function label(): string
    {
        return match ($this) {
            self::Borrowed => 'Borrowed',
            self::Extended => 'Extended',
            self::Overdue => 'Overdue',
            self::Returned => 'Returned',
        };
    }
}
