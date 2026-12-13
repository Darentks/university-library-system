<?php

declare(strict_types=1);

namespace App\Entity;

use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class EnquiryReply
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id;

    #[ORM\Column(type: 'text')]
    public string $content = '';

    #[ORM\Column(length: 255, nullable: true)]
    public ?string $imageFilename = null;

    #[ORM\Column]
    public DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(targetEntity: Enquiry::class, inversedBy: 'replies')]
    #[ORM\JoinColumn(name: 'enquiry_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public Enquiry $enquiry;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'author_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public User $author;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
        $this->createdAt = new DateTimeImmutable();
    }
}
