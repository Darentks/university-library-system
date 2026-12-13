<?php

declare(strict_types=1);

namespace App\Twig\Components\User;

use App\Application\User\Facility\FacilityAvailabilityService;
use App\Entity\Facility;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;

#[AsLiveComponent]
final class FacilityHours
{
    use DefaultActionTrait;

    #[LiveProp]
    public int $facilityId;

    #[LiveProp(writable: true, url: true)]
    public string $date = '';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly FacilityAvailabilityService $availability,
    ) {
    }

    /** @return array{message: string, canBook?: bool, slots?: list<array{start: string, end: string, status: string, width: float}>} */
    public function getSchedule(): array
    {
        if ($this->date === '') {
            return ['message' => 'Select a date to see the daily schedule.'];
        }

        $date = $this->availability->parseDate($this->date);
        if ($date === null) {
            return ['message' => 'Enter a valid date.'];
        }

        $facility = $this->em->getRepository(Facility::class)->findOneBy([
            'id' => $this->facilityId,
            'status' => 'ACTIVE',
            'deletedAt' => null,
        ]);
        if ($facility === null) {
            return ['message' => 'This facility is unavailable.'];
        }

        $hours = $this->availability->openingHours($facility, $date);
        if ($hours === null) {
            return ['message' => 'Opening hours are not available.'];
        }
        if ($hours === []) {
            return $this->formatTimeline($date, 'Closed all day');
        }

        ['opensAt' => $opensAt, 'closesAt' => $closesAt] = $hours;

        return $this->formatTimeline(
            $date,
            $opensAt->format('H:i').' – '.$closesAt->format('H:i'),
            $this->availability->duringOpeningHours($facility, $opensAt, $closesAt),
        );
    }

    public function getTimezoneLabel(): string
    {
        return $this->availability->getTimezoneLabel();
    }

    /**
     * @param list<array{start: DateTimeImmutable, end: DateTimeImmutable, status: 'available'|'booked'}> $slots
     * @return array{message: string, canBook: bool, slots: list<array{start: string, end: string, status: string, width: float}>}
     */
    private function formatTimeline(DateTimeImmutable $date, string $message, array $slots = []): array
    {
        $dayEnd = $date->modify('+1 day');
        $timeline = [];
        $cursor = $date;
        foreach ($slots as $slot) {
            if ($cursor < $slot['start']) {
                $timeline[] = ['start' => $cursor, 'end' => $slot['start'], 'status' => 'closed'];
            }
            $timeline[] = $slot;
            $cursor = $slot['end'];
        }
        if ($cursor < $dayEnd) {
            $timeline[] = ['start' => $cursor, 'end' => $dayEnd, 'status' => 'closed'];
        }

        $daySeconds = $dayEnd->getTimestamp() - $date->getTimestamp();
        $now = new DateTimeImmutable();

        return [
            'message' => $message,
            'canBook' => array_any($slots, static fn (array $slot): bool => $slot['status'] === 'available' && $slot['end'] > $now),
            'slots' => array_map(static fn (array $slot): array => [
                'start' => $slot['start']->format('H:i'),
                'end' => $slot['end'] == $dayEnd ? '24:00' : $slot['end']->format('H:i'),
                'status' => $slot['status'],
                'width' => 100.0 * ($slot['end']->getTimestamp() - $slot['start']->getTimestamp()) / $daySeconds,
            ], $timeline),
        ];
    }
}
