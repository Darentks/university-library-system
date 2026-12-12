<?php

declare(strict_types=1);

namespace App\Application\Admin\Facility;

use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

final readonly class FacilityICalendarUtils
{
    private DateTimeZone $zone;

    /**
     * @throws \DateInvalidTimeZoneException
     */
    public function __construct(
        #[Autowire('%app.timezone%')]
        string $timezone,
    )
    {
        $this->zone = new DateTimeZone($timezone);
    }

    /**
     * Strip off other details to check if only $first and $second differs in DTSTAMP.
     *
     * @param string $first
     * @param string $second
     * @return bool Whether $first and $second are same on the DTSTART
     */
    public function sameHours(string $first, string $second): bool
    {
        $withoutGeneratedValues = static fn(string $ical): string => preg_replace('/^(UID|DTSTAMP):[^\n]*\n/m', '', trim(str_replace("\r\n", "\n", $ical)));

        return $withoutGeneratedValues($first) === $withoutGeneratedValues($second);
    }

    private function localTime(string $utc): ?DateTimeImmutable
    {
        $format = 'Ymd\THis\Z';
        $date = DateTimeImmutable::createFromFormat('!' . $format, $utc, new DateTimeZone('UTC'));
        if (!$date || $date->format($format) !== $utc) {
            return null;
        }
        return $date->setTimezone($this->zone);
    }

    /** Read the weekly event format written by build(). Preserve other calendars verbatim. */
    public function readICal(string $iCalString): ?CreateFacilityDto
    {
        $dto = new CreateFacilityDto();
        if ($iCalString === '') {
            return $dto;
        }

        $lines = str_replace("\r\n", "\n", $iCalString);
        if (!preg_match_all('/^BEGIN:VEVENT\n(.*?)^END:VEVENT$/ms', $lines, $events)) {
            return null;
        }

        $closedDates = [];
        foreach ($events[1] as $event) {
            preg_match('/^DTSTART:(\d{8}T\d{6}Z)$/m', $event, $start);
            preg_match('/^DTEND:(\d{8}T\d{6}Z)$/m', $event, $end);
            if (!$start || !$end || !preg_match('/^RRULE:FREQ=WEEKLY;COUNT=([1-9]\d*)$/m', $event, $rule)) {
                return null;
            }
            $open = $this->localTime($start[1]);
            $close = $this->localTime($end[1]);
            if ($open === null || $close === null || !filter_var($rule[1], FILTER_VALIDATE_INT)) {
                return null;
            }
            $dto->weekStart ??= new DateTimeImmutable($open->modify('monday this week')->format('Y-m-d'));
            $dto->repeatWeeks = (int)$rule[1];
            // Symfony's time fields hold wall-clock times in the application's timezone.
            $dto->operatingHours[$open->format('l')] = [
                'opensAt' => new DateTimeImmutable('1970-01-01 ' . $open->format('H:i')),
                'closesAt' => new DateTimeImmutable('1970-01-01 ' . $close->format('H:i')),
            ];
            preg_match_all('/^EXDATE:(\d{8}T\d{6}Z)$/m', $event, $excluded);
            foreach ($excluded[1] as $value) {
                $local = $this->localTime($value);
                if ($local === null) {
                    return null;
                }
                $date = $local->format('Y-m-d');
                $closedDates[$date] = new DateTimeImmutable($date);
            }
        }
        $dto->excludedDates = array_values($closedDates);

        // Extra recurrence rules or fields cannot be represented by this editor.
        return $this->sameHours($iCalString, $this->serializeICal($dto)) ? $dto : null;
    }

    public function serializeICal(CreateFacilityDto $dto): string
    {
        $utc = new DateTimeZone('UTC');
        $format = static fn(DateTimeImmutable $date): string => $date->setTimezone($utc)->format('Ymd\THis\Z');
        $firstWeek = new DateTimeImmutable($dto->weekStart->format('Y-m-d'), $this->zone);
        $periodEnd = $firstWeek->modify("+{$dto->repeatWeeks} weeks");
        $stamp = $format(new DateTimeImmutable());
        $excluded = [];

        foreach ($dto->excludedDates as $date) {
            $key = $date->format('Y-m-d');
            $localDate = new DateTimeImmutable($key, $this->zone);
            if ($localDate >= $firstWeek && $localDate < $periodEnd) {
                $excluded[$localDate->format('l')][$key] = $key;
            }
        }

        $events = [];
        foreach ($dto->operatingHours as $day => ['opensAt' => $open, 'closesAt' => $close]) {
            if ($open === null || $close === null) {
                continue;
            }

            $date = $firstWeek->modify("this $day")->format('Y-m-d');
            $opensAt = $open->format('H:i');
            $closesAt = $close->format('H:i');
            array_push(
                $events,
                'BEGIN:VEVENT',
                'UID:' . bin2hex(random_bytes(16)) . '@library.example',
                'DTSTAMP:' . $stamp,
                'DTSTART:' . $format(new DateTimeImmutable("$date $opensAt", $this->zone)),
                'DTEND:' . $format(new DateTimeImmutable("$date $closesAt", $this->zone)),
                "RRULE:FREQ=WEEKLY;COUNT={$dto->repeatWeeks}",
                'SUMMARY:Facility opening hours',
            );
            foreach ($excluded[$day] ?? [] as $date) {
                $events[] = 'EXDATE:' . $format(new DateTimeImmutable("$date $opensAt", $this->zone));
            }
            $events[] = 'END:VEVENT';
        }

        return $events === [] ? '' : implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//University Library//Facility Hours//EN',
            ...$events,
            'END:VCALENDAR',
            '',
        ]);
    }
}
