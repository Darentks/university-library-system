<?php

declare(strict_types=1);

namespace App\Entity;

use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Gedmo\Mapping\Annotation as Gedmo;
use Gedmo\Timestampable\Traits\TimestampableEntity;
use Gedmo\Uploadable\Mapping\Validator;

#[ORM\Entity]
class File
{
    use TimestampableEntity;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    public ?int $id;

    #[ORM\Column]
    public string $filename;

    #[ORM\Column(type: Types::TEXT)]
    public string $path;

    #[ORM\Column]
    public string $mimetype;

    #[ORM\Column]
    public int $bytesSize;

    #[ORM\ManyToOne(targetEntity: FileSet::class, inversedBy: 'files')]
    #[ORM\JoinColumn(name: 'set_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    public FileSet $set;

    public function __construct(?int $id = null)
    {
        $this->id = $id;
    }
}
