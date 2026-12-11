<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\FacilityRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;

use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: FacilityRepository::class)]
class Facility
{
    use SoftDeleteableEntity;
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id;

    #[ORM\Column]
    public string $name;

    #[ORM\Column]
    public int $capacity;

    #[ORM\Column]
    public string $status;

    #[ORM\Column(nullable: true)]
    public ?string $description;

    #[ORM\Column(type: Types::TEXT)]
    public string $iCalEvent;

    #[ORM\ManyToOne(targetEntity: FacilityType::class, inversedBy: 'facilities')]
    #[ORM\JoinColumn(name: 'type_id', referencedColumnName: 'id', nullable: false)]
    public FacilityType $type;

    /** @var Collection<int, Booking> */
    #[ORM\OneToMany(targetEntity: Booking::class, mappedBy: 'facility', cascade: ['persist'], orphanRemoval: true)]
    public Collection $bookings;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
        $this->bookings = new ArrayCollection();
    }
}
