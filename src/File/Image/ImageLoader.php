<?php

declare(strict_types=1);

namespace App\File\Image;

use GdImage;

final readonly class ImageLoader
{
    /**
     * @throws ImageProcessingException
     */
    public function Load(string $filepath, ImageFormat $format): GdImage
    {
        $image = match ($format) {
            ImageFormat::JPEG => imagecreatefromjpeg($filepath),
            ImageFormat::GIF => imagecreatefromgif($filepath),
            ImageFormat::WEBP => imagecreatefromwebp($filepath),
            ImageFormat::PNG => imagecreatefrompng($filepath),
        };
        if (!$image) {
            throw new ImageProcessingException("Failed to load file of format $format->value");
        }
        return $image;
    }

    public function Save(GdImage $image, string $filepath, ImageFormat $format, ?int $quality = null): bool
    {
        return match ($format) {
            ImageFormat::JPEG => imagejpeg($image, $filepath, quality: $this->quality ?? -1),
            ImageFormat::GIF => imagegif($image, $filepath),
            ImageFormat::WEBP => imagewebp($image, $filepath, quality: $this->quality ?? -1),
            ImageFormat::PNG => imagepng($image, $filepath, quality: $this->quality ?? -1),
        };
    }
}
