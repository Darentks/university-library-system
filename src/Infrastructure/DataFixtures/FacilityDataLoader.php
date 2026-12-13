<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures;

use App\Application\Admin\Facility\CreateFacilityDto;
use App\Application\Admin\Facility\FacilityICalendarUtils;
use App\Entity\Facility;
use App\Entity\FacilityType;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Override;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * @api
 */
final class FacilityDataLoader extends Fixture
{
    public function __construct(
        private readonly FacilityICalendarUtils $calendar,
        #[Autowire('%app.timezone%')] private readonly string $timezone,
    ) {
    }

    #[Override]
    public function load(ObjectManager $manager): void
    {
        $typeRepository = $manager->getRepository(FacilityType::class);
        $facilityRepository = $manager->getRepository(Facility::class);

        foreach ($this->getFacilityTypes() as $seedType) {
            $existingType = $typeRepository->findOneBy(['name' => $seedType->name]);
            if ($existingType === null) {
                $manager->persist($seedType);
            }

            foreach ($seedType->facilities as $facility) {
                if ($existingType !== null && $facilityRepository->findOneBy([
                    'type' => $existingType,
                    'name' => $facility->name,
                ]) !== null) {
                    continue;
                }

                $facility->type = $existingType ?? $seedType;
                $manager->persist($facility);
            }
        }

        $manager->flush();
    }

    /** @return list<FacilityType> */
    public function getFacilityTypes(): array
    {
        $definitions = [
            'Discussion Room' => ['Group discussions and project meetings.', [10, 12, 6]],
            'Quiet Study Room' => ['Quiet reading and individual study.', [2, 4, 6]],
            'Computer Lab' => ['Workstations for coursework and research.', [12, 16, 20]],
            'Media Room' => ['Viewing and recording audio-visual materials.', [4, 6, 8]],
            'Seminar Room' => ['Workshops, presentations and group sessions.', [12, 16, 20]],
        ];

        $schedule = new CreateFacilityDto();
        $schedule->weekStart = new DateTimeImmutable('monday this week midnight', new DateTimeZone($this->timezone));
        $schedule->repeatWeeks = 52;
        foreach (['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday'] as $day) {
            $schedule->operatingHours[$day] = [
                'opensAt' => $schedule->weekStart->setTime(9, 0),
                'closesAt' => $schedule->weekStart->setTime(18, 0),
            ];
        }
        $schedule->operatingHours['Saturday'] = [
            'opensAt' => $schedule->weekStart->setTime(10, 0),
            'closesAt' => $schedule->weekStart->setTime(14, 0),
        ];

        $types = [];
        foreach ($definitions as $name => [$description, $capacities]) {
            $type = new FacilityType();
            $type->name = $name;
            $type->description = $description;

            foreach (array_combine(['A', 'B', 'C'], $capacities) as $label => $capacity) {
                $facility = new Facility();
                $facility->type = $type;
                $facility->name = $name.' '.$label;
                $facility->description = $description;
                $facility->capacity = $capacity;
                $facility->status = 'ACTIVE';
                $facility->iCalEvent = $this->calendar->serializeICal($schedule);
                $type->facilities->add($facility);
            }

            $types[] = $type;
        }

        return $types;
    }
}
