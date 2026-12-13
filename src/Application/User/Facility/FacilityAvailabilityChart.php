<?php

declare(strict_types=1);

namespace App\Application\User\Facility;

use App\Entity\Facility;
use App\Entity\FacilityType;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\EntityManagerInterface;

final readonly class FacilityAvailabilityChart
{
    public function __construct(private EntityManagerInterface $em, private FacilityAvailabilityService $availability)
    {
    }

    /** @return list<FacilityType> */
    public function types(): array
    {
        return $this->em->createQueryBuilder()
            ->select('DISTINCT type')
            ->from(FacilityType::class, 'type')
            ->join('type.facilities', 'facility')
            ->where('facility.status = :active AND facility.deletedAt IS NULL')
            ->setParameter('active', 'ACTIVE', Types::STRING)
            ->orderBy('type.name', 'ASC')
            ->getQuery()->getResult();
    }

    /**
     * @return array{
     *     hours: list<int>,
     *     rows: list<array{facility: Facility, bands: list<array{status: string, start: string, end: string, minutes: int, bookingStart: ?string, bookingEnd: ?string}>}>
     * }
     */
    public function forDay(DateTimeImmutable $day, ?int $type, ?int $people): array
    {
        $query = $this->em->createQueryBuilder()
            ->select('facility', 'type')
            ->from(Facility::class, 'facility')
            ->join('facility.type', 'type')
            ->where('facility.status = :active AND facility.deletedAt IS NULL')
            ->setParameter('active', 'ACTIVE', Types::STRING)
            ->orderBy('type.name', 'ASC')
            ->addOrderBy('facility.name', 'ASC');

        if ($type !== null) {
            $query->andWhere('type.id = :type')->setParameter('type', $type, Types::INTEGER);
        }
        if ($people !== null) {
            $query->andWhere('facility.capacity >= :people')->setParameter('people', $people, Types::INTEGER);
        }

        /** @var list<Facility> $facilities */
        $facilities = $query->getQuery()->getResult();
        $hours = [];
        $firstHour = 8;
        $lastHour = 21;
        foreach ($facilities as $facility) {
            $opening = $this->availability->openingHours($facility, $day);
            if ($opening) {
                $hours[$facility->id] = $opening;
                $firstHour = min($firstHour, (int) $opening['opensAt']->format('G'));
                $closingHour = (int) $opening['closesAt']->format('G');
                $lastHour = max($lastHour, $closingHour + (int) ($opening['closesAt']->format('i') !== '00'));
            }
        }

        $start = $day->setTime($firstHour, 0);
        $end = $day->setTime($lastHour, 0);
        $now = new DateTimeImmutable('now', $day->getTimezone());
        $nextMinute = $now->setTime((int) $now->format('H'), (int) $now->format('i'))->modify('+1 minute');
        $bookings = $this->availability->bookingsForDay(array_keys($hours), $day);
        $rows = [];

        foreach ($facilities as $facility) {
            $bands = [];
            if (isset($hours[$facility->id])) {
                ['opensAt' => $opensAt, 'closesAt' => $closesAt] = $hours[$facility->id];
                $this->addBand($bands, $start, $opensAt, 'closed');
                foreach ($this->availability->timeSlots($bookings[$facility->id] ?? [], $opensAt, $closesAt) as $slot) {
                    if ($slot['status'] === 'booked') {
                        $this->addBand($bands, $slot['start'], $slot['end'], 'booked');
                    } else {
                        $availableFrom = max($slot['start'], $nextMinute);
                        $this->addBand($bands, $slot['start'], min($availableFrom, $slot['end']), 'elapsed');
                        while ($availableFrom < $slot['end']) {
                            $nextHour = $availableFrom->setTime((int) $availableFrom->format('H'), 0)->modify('+1 hour');
                            $until = min($nextHour, $slot['end']);
                            $this->addBand($bands, $availableFrom, $until, 'available');
                            $availableFrom = $until;
                        }
                    }
                }
                $this->addBand($bands, $closesAt, $end, 'closed');
            } else {
                $this->addBand($bands, $start, $end, 'closed');
            }

            $rows[] = ['facility' => $facility, 'bands' => $bands];
        }

        return ['hours' => range($firstHour, $lastHour - 1), 'rows' => $rows];
    }

    /** @param list<array{status: string, start: string, end: string, minutes: int, bookingStart: ?string, bookingEnd: ?string}> $bands */
    private function addBand(array &$bands, DateTimeImmutable $start, DateTimeImmutable $end, string $status): void
    {
        // Older bookings can contain seconds. Round shared boundaries consistently for the minute-based display.
        $minutes = intdiv($end->getTimestamp(), 60) - intdiv($start->getTimestamp(), 60);
        if ($minutes <= 0) {
            return;
        }

        $bookingStart = $start->format('s') === '00' ? $start : $start->modify('+1 minute');
        $canBook = $status === 'available' && $bookingStart->format('H:i') < $end->format('H:i');
        $bands[] = [
            'status' => $status,
            'start' => $start->format('H:i'),
            'end' => $end->format('H:i') === '00:00' ? '24:00' : $end->format('H:i'),
            'minutes' => $minutes,
            'bookingStart' => $canBook ? $bookingStart->format('H:i') : null,
            'bookingEnd' => $canBook ? $end->format('H:i') : null,
        ];
    }
}
