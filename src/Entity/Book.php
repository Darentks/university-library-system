<?php

declare(strict_types=1);

namespace App\Entity;

use App\Entity\Book\BookCondition;
use App\Entity\Book\Edition;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\SoftDeleteable\Traits\SoftDeleteableEntity;
use Gedmo\Timestampable\Traits\TimestampableEntity;

#[ORM\Entity]
class Book
{
    use SoftDeleteableEntity;
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id;

    #[ORM\Column(nullable: true)]
    public ?string $comment;

    #[ORM\Column(nullable: true)]
    public ?string $shelfLocation;

    #[ORM\ManyToOne(targetEntity: Edition::class, inversedBy: 'books')]
    #[ORM\JoinColumn(name: 'edition_id', referencedColumnName: 'id', nullable: false)]
    public Edition $edition;

    #[ORM\ManyToOne(targetEntity: BookCondition::class, inversedBy: 'books')]
    #[ORM\JoinColumn(name: 'condition_id', referencedColumnName: 'id', nullable: false)]
    public BookCondition $condition;

    #[ORM\OneToOne(targetEntity: FileSet::class, cascade: ['persist'], orphanRemoval: true)]
    #[ORM\JoinColumn(name: 'image_set_id', referencedColumnName: 'id', nullable: true)]
    public ?FileSet $imageSet;

    /** @var Collection<int, Borrow> */
    #[ORM\OneToMany(targetEntity: Borrow::class, mappedBy: 'book', cascade: ['persist', 'remove'], fetch: 'EXTRA_LAZY')]
    public Collection $borrows;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
        $this->borrows = new ArrayCollection();
    }

    public function getCurrentBorrow(): ?Borrow
    {
        foreach ($this->borrows as $borrow) {
            if ($borrow->isActive()) {
                return $borrow;
            }
        }

        return null;
    }

    public function isAvailable(): bool
    {
        return $this->getCurrentBorrow() === null;
    }
}
