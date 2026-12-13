<?php

declare(strict_types=1);

namespace App\File\Image;

use GdImage;

interface ImageProcessor
{
    /**
     * @param GdImage $image
     * @return GdImage
     * @throws ImageProcessingException
     */
    public function Apply(GdImage $image): GdImage;
}
