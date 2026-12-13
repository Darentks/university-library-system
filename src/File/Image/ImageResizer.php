<?php

declare(strict_types=1);

namespace App\File\Image;

use GdImage;
use Override;

final readonly class ImageResizer implements ImageProcessor
{
    /**
     * @param int $targetWidth
     * @param ?int $targetHeight
     * @param int $mode One of IMG_NEAREST_NEIGHBOUR, IMG_BILINEAR_FIXED, IMG_BICUBIC, IMG_BICUBIC_FIXED
     * @param ?ImageProcessor $inner
     */
    public function __construct(
        private int $targetWidth,
        private ?int $targetHeight = null,
        private int $mode = IMG_BILINEAR_FIXED,
        private ?ImageProcessor $inner = null
    ) {

    }

    #[Override]
    public function Apply(GdImage $image): GdImage
    {
        $image = imagescale($image, width: $this->targetWidth, height: $this->targetHeight ?? -1, mode: $this->mode);
        if (!$image) {
            throw new ImageProcessingException('Failed to crop image');
        }
        return $this->inner != null ? $this->inner->Apply($image) : $image;
    }
}
