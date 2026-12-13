<?php

declare(strict_types=1);

namespace App\File;

use App\File\Store\FileStore;
use App\File\Store\LocalFileStore;
use App\File\Store\S3FileStore;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class FileStoreFactory
{
    /**
     * @param iterable<FileStore> $fileStores
     */
    public function __construct(
        private iterable $fileStores,
    )
    {
    }

    /** @noinspection PhpLoopCanBeConvertedToArrayFindInspection */
    public function getSupported(string $identifier): ?FileStore
    {
        foreach ($this->fileStores as $fileStore) {
            if ($fileStore->CanResolve($identifier)) return $fileStore;
        }
        return null;
    }

    public function getPreferred(UploadedFile $file): ?FileStore
    {
        $s3 = $local = null;
        foreach ($this->fileStores as $store) {
            if (is_a($store, S3FileStore::class)) $s3 = $store;
            else if (is_a($store, LocalFileStore::class)) $local = $store;
        }

        $fileSize = $file->getSize();
        return match (true) {
            $fileSize >= 10_000_000 && $s3 != null => $s3,
            $fileSize >= 0 && $local != null => $local,
            default => null,
        };
    }
}
