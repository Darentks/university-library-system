<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'cart')]
class Cart
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\OneToOne(targetEntity: User::class, inversedBy: 'cart')]
    #[ORM\JoinColumn(name: 'member_id', referencedColumnName: 'id', nullable: false, unique: true, onDelete: 'CASCADE')]
    public User $member;

    #[ORM\Column]
    public DateTimeImmutable $createdAt;

    /** @var Collection<int, CartItem> */
    #[ORM\OneToMany(targetEntity: CartItem::class, mappedBy: 'cart', cascade: ['persist'], orphanRemoval: true)]
    public Collection $items;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
        $this->createdAt = new DateTimeImmutable();
        $this->items = new ArrayCollection();
    }

    public function addItem(CartItem $item): void
    {
        if (!$this->items->contains($item)) {
            $item->cart = $this;
            $this->items->add($item);
        }
    }
}
