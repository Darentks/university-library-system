<?php

declare(strict_types=1);

namespace App\Application\User\Enquiry;

use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class EnquiryImageStorage
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/var/enquiry-images')]
        private string $directory,
    ) {
    }

    public function store(UploadedFile $image): string
    {
        $extension = strtolower((string) $image->guessExtension());
        if (!in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'bmp', 'avif'], true)) {
            throw new RuntimeException('Unsupported image type.');
        }

        if (!is_dir($this->directory) && !mkdir($this->directory, 0770, true) && !is_dir($this->directory)) {
            throw new RuntimeException('Could not create the enquiry image directory.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $extension;
        $image->move($this->directory, $filename);

        return $filename;
    }

    public function path(string $filename): string
    {
        if (!preg_match('/\A[a-f0-9]{32}\.(?:jpe?g|png|gif|webp|bmp|avif)\z/i', $filename)) {
            throw new RuntimeException('Invalid enquiry image name.');
        }

        return $this->directory . DIRECTORY_SEPARATOR . $filename;
    }
}
