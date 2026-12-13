<?php

declare(strict_types=1);

namespace App\Application\Admin\Booking;

use Symfony\Contracts\EventDispatcher\Event;

final class BookingCancelledEvent extends Event
{
    public function __construct(public readonly int $bookingId)
    {
    }
}
