<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Booking\BookingStatus;
use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity]
class Booking
{
    use TimestampableEntity;
    use SoftDeleteableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id;

    #[ORM\Column]
    public DateTimeImmutable $startAt;

    #[ORM\Column]
    public DateTimeImmutable $endAt;

    /** @var list<string> */
    #[ORM\Column(type: Types::JSON, options: ['default' => '[]'])]
    public array $attendeeEmails = [];

    #[ORM\ManyToOne(targetEntity: User::class, inversedBy: 'bookings')]
    #[ORM\JoinColumn(name: 'user_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public User $user;

    #[ORM\ManyToOne(targetEntity: Facility::class, inversedBy: 'bookings')]
    #[ORM\JoinColumn(name: 'facility_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public Facility $facility;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
    }

    public function isCancelled(): bool
    {
        return $this->isDeleted();
    }

    public function getStatus(): BookingStatus
    {
        return $this->isCancelled() ? BookingStatus::Cancelled : BookingStatus::Booked;
    }
}
