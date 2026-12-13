<?php

declare(strict_types=1);

namespace App\File\Image;

enum ImageFormat: string
{
    case JPEG = 'image/jpeg';
    case GIF = 'image/gif';
    case WEBP = 'image/webp';
    case PNG = 'image/png';
}
