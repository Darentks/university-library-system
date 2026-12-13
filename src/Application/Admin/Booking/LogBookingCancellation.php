<?php

declare(strict_types=1);

namespace App\Application\Admin\Booking;

use Psr\Log\LoggerInterface;

final readonly class LogBookingCancellation
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function __invoke(BookingCancelledEvent $event): void
    {
        $this->logger->info('Booking cancelled.', ['booking_id' => $event->bookingId]);
    }
}
