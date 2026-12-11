<?php

declare(strict_types=1);

namespace App\Entity;

use App\Repository\LateFeeRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity(repositoryClass: LateFeeRepository::class)]
class LateFee
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id;

    #[ORM\ManyToOne(targetEntity: Borrow::class, inversedBy: 'lateFees')]
    #[ORM\JoinColumn(name: 'borrow_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public Borrow $borrow;

    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 2)]
    public string $amount;

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $reason = null;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
    }
}
