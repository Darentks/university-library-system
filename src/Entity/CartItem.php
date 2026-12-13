<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'cart_item', uniqueConstraints: [new ORM\UniqueConstraint(name: 'uniq_cart_book', columns: ['cart_id', 'book_id'])])]
class CartItem
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Cart::class, inversedBy: 'items')]
    #[ORM\JoinColumn(name: 'cart_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public Cart $cart;

    #[ORM\ManyToOne(targetEntity: Book::class, inversedBy: 'cartItems')]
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
