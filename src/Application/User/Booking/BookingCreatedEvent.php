<?php

declare(strict_types=1);

namespace App\Application\User\Booking;

use Symfony\Contracts\EventDispatcher\Event;

final class BookingCreatedEvent extends Event
{
    public function __construct(public readonly int $bookingId)
    {
    }
}
