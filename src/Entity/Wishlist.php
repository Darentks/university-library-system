<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'wishlist')]
class Wishlist
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\OneToOne(targetEntity: User::class, inversedBy: 'wishlist')]
    #[ORM\JoinColumn(name: 'member_id', referencedColumnName: 'id', unique: true, nullable: false, onDelete: 'CASCADE')]
    public User $member;

    #[ORM\Column]
    public DateTimeImmutable $createdAt;

    /** @var Collection<int, WishlistItem> */
    #[ORM\OneToMany(targetEntity: WishlistItem::class, mappedBy: 'wishlist', cascade: ['persist'], orphanRemoval: true)]
    public Collection $items;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
        $this->createdAt = new DateTimeImmutable();
        $this->items = new ArrayCollection();
    }

    public function addItem(WishlistItem $item): void
    {
        if (!$this->items->contains($item)) {
            $item->wishlist = $this;
            $this->items->add($item);
        }
    }
}
