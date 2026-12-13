<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'wishlist_item', uniqueConstraints: [new ORM\UniqueConstraint(name: 'uniq_wishlist_book', columns: ['wishlist_id', 'book_id'])])]
class WishlistItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Wishlist::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'wishlist_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public Wishlist $wishlist;

    #[ORM\ManyToOne(targetEntity: Book::class, inversedBy: 'wishlistItems')]
    #[ORM\JoinColumn(name: 'book_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public Book $book;

    #[ORM\Column]
    public DateTimeImmutable $addedAt;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
        $this->addedAt = new DateTimeImmutable();
    }
}
