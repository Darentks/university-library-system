<?php

declare(strict_types=1);

namespace App\Application\User\File;

use App\Entity\File;
use App\File\FileStoreFactory;
use App\File\Image\ImageCropper;
use App\File\Image\ImageFormat;
use App\File\Image\ImageFormatConverter;
use App\File\Image\ImageLoader;
use App\File\Image\ImageResizer;
use App\File\Image\ImageScaler;
use App\File\Image\NoOpImageProcessor;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/image', requirements: ['id' => '\d+'])]
final class ImageController extends AbstractController
{
    public function __construct(
        private readonly ImageLoader      $imageLoader,
        private readonly FileStoreFactory $filestores,
        private readonly Filesystem       $filesystem
    )
    {
    }

    #[Route('/{id}', name: 'app_image')]
    public function processImage(File $file, #[MapQueryString] ImageProcessQuery $query): Response
    {
        $filestore = $this->filestores->getSupported($file->path);
        if ($filestore == null) {
            throw $this->createNotFoundException();
        }

        $format = ImageFormat::tryFrom($file->mimetype);
        if ($format == null) {
            throw $this->createNotFoundException();
        }

        $imagePath = $filestore->Download($file->path);
        if ($imagePath == null) {
            throw $this->createNotFoundException();
        }

        $processor = new NoOpImageProcessor();
        if ($query->scale != null) {
            $processor = new ImageScaler($query->scale, inner: $processor);
        }
        if (($dimension = $query->getWidthHeight()) != null) {
            $processor = new ImageResizer($dimension['width'], $dimension['height'], inner: $processor);
        }
        if (($crop = $query->getCropping()) != null) {
            $processor = new ImageCropper($crop['x'], $crop['y'], $crop['width'], $crop['height'], inner: $processor);
        }
        if ($query->format != null) {
            $processor = new ImageFormatConverter($query->format, $query->quality, inner: $processor);
        }

        $image = $this->imageLoader->Load($imagePath, $format);
        $image = $processor->Apply($image);

        $tmpPath = $this->filesystem->tempnam('/tmp', 'prefix_');
        $this->imageLoader->Save($image, $tmpPath, $query->format ?? $format);

        $response = new BinaryFileResponse($tmpPath, 200);
        $response->headers->set('Content-Type', $file->mimetype ?: 'application/octet-stream');
        $response->setContentDisposition(ResponseHeaderBag::DISPOSITION_INLINE, $file->filename);
        return $response;
    }
}
