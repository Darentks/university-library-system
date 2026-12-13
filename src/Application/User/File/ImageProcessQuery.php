<?php

declare(strict_types=1);

namespace App\Application\User\File;

use App\File\Image\ImageFormat;
use Symfony\Component\Validator\Constraints as Assert;

final class ImageProcessQuery
{
    public function __construct(
        public readonly ?ImageFormat $format = null,
        public readonly ?int         $quality = null,
        public readonly ?float       $scale = null,
        #[Assert\Regex('/^[1-9]\d*(x[1-9]\d*)?/')]
        public readonly ?string      $dimensions = null,
        #[Assert\Regex('/^[1-9]\d*x[1-9]\d*-[1-9]\d*x[1-9]\d*/')]
        public readonly ?string      $crop = null,
    )
    {
    }

    /**
     * @return ?array{width: int, height: ?int}
     */
    public function getWidthHeight(): ?array
    {
        if ($this->dimensions == null) {
            return null;
        }

        $dimensions = array_map(intval(...), explode('x', $this->dimensions, 2));
        return [
            'width' => $dimensions[0],
            'height' => $dimensions[1] ?? null
        ];
    }

    /**
     * @return ?array{x: int, y: int, width: int, height: int}
     */
    public function getCropping(): ?array
    {
        if ($this->crop == null)
        {
            return null;
        }

        $crops = array_map(
            fn (string $pairs) => array_map(intval(...), explode('x', $pairs, 2)),
            explode('-', $this->crop)
        );
        return [
            'x' => $crops[0][0],
            'y' => $crops[0][1],
            'width' => $crops[1][0],
            'height' => $crops[1][1]
        ];
    }
}
