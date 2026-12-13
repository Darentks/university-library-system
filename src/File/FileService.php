<?php

declare(strict_types=1);

namespace App\File;

use App\Entity\File;
use App\Entity\FileSet;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class FileService
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private FileStoreFactory       $fileStores,
    )
    {
    }

    /**
     * @param UploadedFile ...$uploads
     * @return FileSet
     */
    public function uploadAll(UploadedFile...$uploads): FileSet
    {
        $fileSet = new FileSet();

        foreach ($uploads as $upload) {
            $file = new File();
            $file->set = $fileSet;
            $file->filename = $upload->getClientOriginalName();
            $file->bytesSize = $upload->getSize();
            $file->mimetype = $upload->guessClientExtension();
            $file->path = $this->fileStores->getPreferred($upload)
                ->Save($upload);

            $fileSet->files->add($file);
        }

        $this->entityManager->persist($fileSet);
        $this->entityManager->flush();

        return $fileSet;
    }
}
