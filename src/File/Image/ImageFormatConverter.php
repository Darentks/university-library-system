<?php

declare(strict_types=1);

namespace App\File\Image;

use GdImage;
use Override;

final readonly class ImageFormatConverter implements ImageProcessor
{
    private ImageLoader $imageLoader;

    public function __construct(
        private ImageFormat $targetFormat,
        private ?int $quality = null,
        private ?ImageProcessor $inner = null
    )
    {
        $this->imageLoader = new ImageLoader();
    }

    #[Override]
    public function Apply(GdImage $image): GdImage
    {
        $tmp = tmpfile();
        if (!$tmp) {
            throw new ImageProcessingException('Can\'t create temporary file');
        }
        $tmpPath = stream_get_meta_data($tmp)['uri'];

        $success = $this->imageLoader->Save($image, $tmpPath, $this->targetFormat, $this->quality);
        if (!$success) {
            throw new ImageProcessingException('Failed to convert file');
        }
        fseek($tmp, 0);

        try {
            $image = $this->imageLoader->Load($tmpPath, $this->targetFormat);
        } finally {
            fclose($tmp);
        }
        return $this->inner != null ? $this->inner->Apply($image) : $image;
    }
}
