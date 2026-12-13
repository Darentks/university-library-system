<?php

declare(strict_types=1);

namespace App\File\Image;

use GdImage;
use Override;

final readonly class NoOpImageProcessor implements ImageProcessor
{
    public function __construct(
        private ?ImageCropper $inner = null,
    ) {
    }

    #[Override]
    public function Apply(GdImage $image): GdImage
    {
        return $this->inner != null ? $this->Apply($image) : $image;
    }
}
