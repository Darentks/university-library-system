<?php

declare(strict_types=1);

namespace App\Application\User\Booking;

use App\Application\User\Facility\FacilityAvailabilityService;
use App\Entity\Booking;
use App\Entity\Facility;
use App\Entity\User;
use App\EventHub;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class BookingCreationService
{
    private const int MAX_DURATION_SECONDS = 2 * 3600;

    public function __construct(
        private EntityManagerInterface $em,
        private FacilityAvailabilityService $availability,
        private EventHub $eventHub,
        private AttendeeEmailLookup $attendeeEmailLookup,
    ) {
    }

    public function requiredAttendeeCount(Facility $facility): int
    {
        return max(0, intdiv($facility->capacity, 2) - 1);
    }

    /** @param list<string> $attendeeEmails */
    public function create(
        Facility $facility,
        User $user,
        DateTimeImmutable $startAt,
        DateTimeImmutable $endAt,
        array $attendeeEmails,
    ): Booking|string {
        if ($endAt <= $startAt) {
            return 'End time must be later than start time.';
        }
        if ($endAt->getTimestamp() - $startAt->getTimestamp() > self::MAX_DURATION_SECONDS) {
            return 'A booking can last at most two hours.';
        }

        $emailKeys = array_map('strtolower', $attendeeEmails);
        if (in_array(strtolower($user->email), $emailKeys, true) || count(array_unique($emailKeys)) !== count($emailKeys)) {
            return 'Enter a different email for each guest. Leave out your own email.';
        }

        $result = $this->em->wrapInTransaction(function () use ($facility, $user, $startAt, $endAt, $attendeeEmails): Booking|string {
            // Lock the facility before checking bookings, even when its schedule is empty.
            $this->em->refresh($facility, LockMode::PESSIMISTIC_WRITE);
            if ($facility->isDeleted() || $facility->status !== 'ACTIVE') {
                return 'This facility is unavailable.';
            }
            $requiredAttendees = $this->requiredAttendeeCount($facility);
            if (count($attendeeEmails) !== $requiredAttendees) {
                return sprintf('This facility requires %d guest email addresses.', $requiredAttendees);
            }
            if (!$this->attendeeEmailLookup->allRegistered($attendeeEmails)) {
                return 'Each guest email must belong to a registered user.';
            }
            if ($startAt <= new DateTimeImmutable()) {
                return 'Select a start time in the future.';
            }

            $hours = $this->availability->openingHours($facility, $startAt);
            if (!$hours || $startAt < $hours['opensAt'] || $endAt > $hours['closesAt']) {
                return 'Select a time within the opening hours for this date.';
            }
            if ($this->availability->hasBookingDuring($facility, $startAt, $endAt)) {
                return 'This time is already booked. Select another time.';
            }

            $storageZone = new DateTimeZone(date_default_timezone_get());
            $booking = new Booking();
            $booking->facility = $facility;
            $booking->user = $user;
            $booking->startAt = $startAt->setTimezone($storageZone);
            $booking->endAt = $endAt->setTimezone($storageZone);
            $booking->attendeeEmails = $attendeeEmails;
            $this->em->persist($booking);

            return $booking;
        });

        if ($result instanceof Booking) {
            assert($result->id !== null);
            $this->eventHub->publish(new BookingCreatedEvent($result->id));
        }

        return $result;
    }
}
