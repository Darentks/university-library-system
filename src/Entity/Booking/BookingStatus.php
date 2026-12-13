<?php

declare(strict_types=1);

namespace App\Entity\Booking;

enum BookingStatus: string
{
    case Booked = 'booked';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Booked => 'Booked',
            self::Cancelled => 'Cancelled',
        };
    }
}
