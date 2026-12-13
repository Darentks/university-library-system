<?php

declare(strict_types=1);

namespace App\File;

use App\Entity\File;
use App\Entity\FileSet;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

/**
 * @api
 */
final readonly class FileService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private FileStoreFactory       $fileStores,
    )
    {
    }

    /**
     * @param UploadedFile $upload
     * @return File
     * @throws NoSupportedFileStore
     */
    public function Upload(UploadedFile $upload): File
    {
        $fileStore = $this->fileStores->getPreferred($upload);
        if ($fileStore == null) {
            throw new NoSupportedFileStore();
        }

        $identifier = $fileStore->Save($upload);
        if ($identifier == null) {
            throw new NoSupportedFileStore();
        }

        $file = new File();
        $file->filename = $upload->getClientOriginalName();
        $file->bytesSize = $upload->getSize();
        $file->mimetype = $upload->guessClientExtension() ?? $upload->getClientMimeType();
        $file->path = $identifier;

        return $file;
    }

    /**
     * @param UploadedFile ...$uploads
     * @return FileSet
     * @throws NoSupportedFileStore
     */
    public function UploadAll(UploadedFile...$uploads): FileSet
    {
        $fileSet = new FileSet();

        foreach ($uploads as $upload) {
            $file = $this->upload($upload);
            $file->set = $fileSet;

            $fileSet->files->add($file);
        }

        $this->entityManager->persist($fileSet);
        $this->entityManager->flush();

        return $fileSet;
    }
}
