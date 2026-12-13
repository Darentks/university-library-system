<?php

declare(strict_types=1);

namespace App\Application\User\Booking;

use Psr\Log\LoggerInterface;

final readonly class LogBookingCreation
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function __invoke(BookingCreatedEvent $event): void
    {
        $this->logger->info('Booking created.', ['booking_id' => $event->bookingId]);
    }
}
