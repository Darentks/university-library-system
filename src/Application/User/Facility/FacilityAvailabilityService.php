<?php

declare(strict_types=1);

namespace App\Application\User\Facility;

use App\Application\Admin\Facility\FacilityICalendarUtils;
use App\Entity\Booking;
use App\Entity\Facility;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class FacilityAvailabilityService
{
    private DateTimeZone $zone;

    public function __construct(
        private EntityManagerInterface $em,
        private FacilityICalendarUtils $calendar,
        #[Autowire('%app.timezone%')] string $timezone,
    ) {
        $this->zone = new DateTimeZone($timezone);
    }

    public function parseDate(string $value): ?DateTimeImmutable
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value, $this->zone);

        return $date && $date->format('Y-m-d') === $value ? $date : null;
    }

    public function getTimezoneLabel(): string
    {
        return str_replace('_', ' ', $this->zone->getName());
    }

    /**
     * An empty array represents a closed day. Null represents a missing or unreadable schedule.
     *
     * @return array{opensAt: DateTimeImmutable, closesAt: DateTimeImmutable}|array{}|null
     */
    public function openingHours(Facility $facility, DateTimeImmutable $date): ?array
    {
        $schedule = $this->calendar->readICal($facility->iCalEvent);
        if ($schedule === null || $schedule->weekStart === null) {
            return null;
        }

        $date = $date->setTimezone($this->zone)->setTime(0, 0);
        $weekStart = new DateTimeImmutable($schedule->weekStart->format('Y-m-d'), $this->zone);
        $periodEnd = $weekStart->modify("+{$schedule->repeatWeeks} weeks");
        $day = $date->format('Y-m-d');
        $isExcluded = array_any($schedule->excludedDates, static fn (DateTimeImmutable $excluded): bool => $excluded->format('Y-m-d') === $day);
        if ($date < $weekStart || $date >= $periodEnd || $isExcluded) {
            return [];
        }

        $hours = $schedule->operatingHours[$date->format('l')];
        if ($hours['opensAt'] === null || $hours['closesAt'] === null) {
            return [];
        }

        $opensAt = new DateTimeImmutable($day.' '.$hours['opensAt']->format('H:i'), $this->zone);
        $closesAt = new DateTimeImmutable($day.' '.$hours['closesAt']->format('H:i'), $this->zone);

        return $opensAt < $closesAt ? ['opensAt' => $opensAt, 'closesAt' => $closesAt] : null;
    }

    public function hasBookingDuring(Facility $facility, DateTimeImmutable $startAt, DateTimeImmutable $endAt): bool
    {
        return $this->overlappingBookings($facility, $startAt, $endAt)
            ->select('booking.id')
            ->setMaxResults(1)
            ->getQuery()
            ->getScalarResult() !== [];
    }

    /** @return list<array{start: DateTimeImmutable, end: DateTimeImmutable, status: 'available'|'booked'}> */
    public function duringOpeningHours(Facility $facility, DateTimeImmutable $opensAt, DateTimeImmutable $closesAt): array
    {
        /** @var list<Booking> $bookings */
        $bookings = $this->overlappingBookings($facility, $opensAt, $closesAt)
            ->select('booking')
            ->orderBy('booking.startAt', 'ASC')
            ->getQuery()
            ->getResult();

        $slots = [];
        $cursor = $opensAt;
        $displayZone = $opensAt->getTimezone();
        foreach ($bookings as $booking) {
            $start = max($opensAt, $booking->startAt->setTimezone($displayZone));
            $end = min($closesAt, $booking->endAt->setTimezone($displayZone));
            if ($end <= $start || $end <= $cursor) {
                continue;
            }

            if ($start > $cursor) {
                $slots[] = ['start' => $cursor, 'end' => $start, 'status' => 'available'];
            }

            $last = array_key_last($slots);
            if ($last !== null && $slots[$last]['status'] === 'booked') {
                $slots[$last]['end'] = $end;
            } else {
                $slots[] = ['start' => $start, 'end' => $end, 'status' => 'booked'];
            }
            $cursor = $end;
        }

        if ($cursor < $closesAt) {
            $slots[] = ['start' => $cursor, 'end' => $closesAt, 'status' => 'available'];
        }

        return $slots;
    }

    private function overlappingBookings(Facility $facility, DateTimeImmutable $startAt, DateTimeImmutable $endAt): QueryBuilder
    {
        // Doctrine hydrates the timezone-less booking columns in PHP's default timezone.
        $storageZone = new DateTimeZone(date_default_timezone_get());

        return $this->em->createQueryBuilder()
            ->from(Booking::class, 'booking')
            ->where('booking.facility = :facilityId')
            ->andWhere('booking.deletedAt IS NULL')
            ->andWhere('booking.startAt < :endAt')
            ->andWhere('booking.endAt > :startAt')
            ->setParameter('facilityId', $facility->id, Types::INTEGER)
            ->setParameter('startAt', $startAt->setTimezone($storageZone), Types::DATETIME_IMMUTABLE)
            ->setParameter('endAt', $endAt->setTimezone($storageZone), Types::DATETIME_IMMUTABLE);
    }
}
