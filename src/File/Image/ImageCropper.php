<?php

declare(strict_types=1);

namespace App\File\Image;

use GdImage;
use Override;

final readonly class ImageCropper implements ImageProcessor
{
    public function __construct(
        private int $topLeftX,
        private int $topLeftY,
        private int $width,
        private int $height,
        private ?ImageProcessor $inner = null,
    ) {
    }

    /**
     * @throws ImageProcessingException
     */
    #[Override]
    public function Apply(GdImage $image): GdImage
    {
        $image = imagecrop($image, [
            'x' => $this->topLeftX,
            'y' => $this->topLeftY,
            'width' => $this->width,
            'height' => $this->height
        ]);
        if (!$image) {
            throw new ImageProcessingException('Failed to crop image');
        }
        return $this->inner != null ? $this->inner->Apply($image) : $image;
    }
}
