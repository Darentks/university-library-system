<?php

declare(strict_types=1);

namespace App\File\Image;

use GdImage;
use Override;

final readonly class ImageScaler implements ImageProcessor
{

    /**
     * @param float $targetScale
     * @param int $mode One of IMG_NEAREST_NEIGHBOUR, IMG_BILINEAR_FIXED, IMG_BICUBIC, IMG_BICUBIC_FIXED
     * @param ?ImageProcessor $inner
     */
    public function __construct(
        private float $targetScale,
        private int $mode = IMG_BILINEAR_FIXED,
        private ?ImageProcessor $inner = null
    )
    {
    }

    #[Override]
    public function Apply(GdImage $image): GdImage
    {
        $currentWidth = imagesx($image);
        $targetWidth = (int) floor($currentWidth * $this->targetScale);

        $image = imagescale($image, $targetWidth, mode: $this->mode);
        if (!$image) {
            throw new ImageProcessingException('Failed to crop image');
        }
        return $this->inner != null ? $this->inner->Apply($image) : $image;
    }
}
