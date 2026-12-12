<?php

declare(strict_types=1);

namespace App\Infrastructure\DataFixtures;

use App\Entity\Facility;
use App\Entity\FacilityType;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Override;

/**
 * @api
 */
final class FacilityDataLoader extends Fixture
{
    #[Override]
    public function load(ObjectManager $manager): void
    {
        $facilityRepository = $manager->getRepository(FacilityType::class);

        $facilityTypes = $this->getFacilityTypes();
        foreach ($facilityTypes as $type) {
            if ($facilityRepository->findBy(['name' => $type->name]) != null) {
                continue;
            }

            $manager->persist($type);

            foreach ($type->facilities as $facility) {
                $manager->persist($facility);
            }
        }

        $manager->flush();
    }

    /**
     * @return list<FacilityType>
     */
    public function getFacilityTypes(): array
    {
        return [
            (function (): FacilityType {
                $discussionRoom = new FacilityType();
                $discussionRoom->name = 'Discussion Room';
                $discussionRoom->description = 'Give person discussion space for general discussion.';
                $discussionRoom->facilities->add(
                    (function () use ($discussionRoom): Facility {
                        $facility = new Facility();
                        $facility->type = $discussionRoom;
                        $facility->name = 'Discussion Room A';
                        $facility->description = 'Room for 10 people';
                        $facility->capacity = 10;
                        $facility->status = 'ACTIVE';
                        $facility->iCalEvent = <<<'EOD'
                        BEGIN:VCALENDAR
                        VERSION:2.0
                        PRODID:-//University Library//Facility Hours//EN
                        BEGIN:VEVENT
                        UID:ab61267f14c9711a96290b809802288e@library.example
                        DTSTAMP:20261211T184934Z
                        DTSTART:20261214T030000Z
                        DTEND:20261214T120000Z
                        RRULE:FREQ=WEEKLY;COUNT=3
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:f4aaa034c042fb3e2e2c293e13c63543@library.example
                        DTSTAMP:20261211T184934Z
                        DTSTART:20261215T020000Z
                        DTEND:20261215T113000Z
                        RRULE:FREQ=WEEKLY;COUNT=3
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:66ad9998824a0b9ac5462f72a188efd7@library.example
                        DTSTAMP:20261211T184934Z
                        DTSTART:20261216T003000Z
                        DTEND:20261216T123000Z
                        RRULE:FREQ=WEEKLY;COUNT=3
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:7b3b49a734ca9aa3df0ba216af6fd08b@library.example
                        DTSTAMP:20261211T184934Z
                        DTSTART:20261217T001000Z
                        DTEND:20261217T001800Z
                        RRULE:FREQ=WEEKLY;COUNT=3
                        SUMMARY:Facility opening hours
                        EXDATE:20261217T001000Z
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:7ca7a855a3c1eea8b5ef63e42536a037@library.example
                        DTSTAMP:20261211T184934Z
                        DTSTART:20261218T011800Z
                        DTEND:20261218T091800Z
                        RRULE:FREQ=WEEKLY;COUNT=3
                        SUMMARY:Facility opening hours
                        EXDATE:20261218T011800Z
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:fc288806066b663364073bef18e97088@library.example
                        DTSTAMP:20261211T184934Z
                        DTSTART:20261218T211800Z
                        DTEND:20261219T093000Z
                        RRULE:FREQ=WEEKLY;COUNT=3
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:2ebbaeedb3c8491a105572853c16aa37@library.example
                        DTSTAMP:20261211T184934Z
                        DTSTART:20261219T231800Z
                        DTEND:20261220T061800Z
                        RRULE:FREQ=WEEKLY;COUNT=3
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        END:VCALENDAR
                        EOD;
                        return $facility;
                    })()
                );
                $discussionRoom->facilities->add(
                    (function () use ($discussionRoom): Facility {
                        $facility = new Facility();
                        $facility->type = $discussionRoom;
                        $facility->name = 'Discussion Room B';
                        $facility->description = 'Room for 12 people';
                        $facility->capacity = 12;
                        $facility->status = 'ACTIVE';
                        $facility->iCalEvent = <<<'EOD'
                        BEGIN:VCALENDAR
                        VERSION:2.0
                        PRODID:-//University Library//Facility Hours//EN
                        BEGIN:VEVENT
                        UID:6c2cf7e6b7bed003653b62d2fbb5c639@library.example
                        DTSTAMP:20261211T185156Z
                        DTSTART:20261227T185200Z
                        DTEND:20261228T065500Z
                        RRULE:FREQ=WEEKLY;COUNT=12
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:3095d226e33156a4cea87181b3f61203@library.example
                        DTSTAMP:20261211T185156Z
                        DTSTART:20261228T185100Z
                        DTEND:20261228T185400Z
                        RRULE:FREQ=WEEKLY;COUNT=12
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:95a20e11464b13ff66c858f3b4ec8d27@library.example
                        DTSTAMP:20261211T185156Z
                        DTSTART:20261229T205100Z
                        DTEND:20261230T115100Z
                        RRULE:FREQ=WEEKLY;COUNT=12
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:97cbefb3ac5f9313497c3a642ef21a33@library.example
                        DTSTAMP:20261211T185156Z
                        DTSTART:20261230T185300Z
                        DTEND:20261231T065100Z
                        RRULE:FREQ=WEEKLY;COUNT=12
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:3aeaa92e8e8b6c21e0fc7fc6b0bb45ed@library.example
                        DTSTAMP:20261211T185156Z
                        DTSTART:20261231T185100Z
                        DTEND:20270101T065100Z
                        RRULE:FREQ=WEEKLY;COUNT=12
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:25f8e68d662b5a27ebf5a3b11c125cb2@library.example
                        DTSTAMP:20261211T185156Z
                        DTSTART:20270101T185100Z
                        DTEND:20270102T065100Z
                        RRULE:FREQ=WEEKLY;COUNT=12
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        BEGIN:VEVENT
                        UID:77d92d8058144a9051a91a3cf5920aa1@library.example
                        DTSTAMP:20261211T185156Z
                        DTSTART:20270102T185100Z
                        DTEND:20270103T065100Z
                        RRULE:FREQ=WEEKLY;COUNT=12
                        SUMMARY:Facility opening hours
                        END:VEVENT
                        END:VCALENDAR
                        EOD;
                        return $facility;
                    })()
                );
                return $discussionRoom;
            })()
        ];
    }
}
