<?php

declare(strict_types=1);

namespace App\File\Store;

use Symfony\Component\HttpFoundation\File\UploadedFile;

interface FileStore
{
    /**
     * @param UploadedFile $file
     * @return ?string The identifier. Null if failed.
     */
    public function Save(UploadedFile $file): ?string;

    /**
     * @param string $identifier
     * @return bool Whether the file is deleted
     */
    public function Delete(string $identifier): bool;

    /**
     * @param string $identifier
     * @return ?string The file resolvable source url. Null if file doesn't exists.
     */
    public function Resolve(string $identifier): ?string;

    /**
     * @param string $identifier
     * @return bool
     */
    public function CanResolve(string $identifier): bool;

    /**
     * @param string $identifier
     * @return ?string The local filepath of the file. Null if file doesn't exists.
     */
    public function Download(string $identifier): ?string;
}
