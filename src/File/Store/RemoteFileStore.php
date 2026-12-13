<?php

declare(strict_types=1);

namespace App\File\Store;

use Exception;
use Symfony\Component\HttpFoundation\File\UploadedFile;

final readonly class RemoteFileStore implements FileStore
{
    private static function GetPath(string $identifier): string
    {
        return substr($identifier, strlen('remote:'));
    }

    public function Save(UploadedFile $file): ?string
    {
        throw new Exception();
    }

    public function Delete(string $identifier): bool
    {
        return true;
    }

    public function Resolve(string $identifier): ?string
    {
        return self::GetPath($identifier) ?: null;
    }

    public function CanResolve(string $identifier): bool
    {
        return str_starts_with($identifier, 'remote:');
    }

    public function Download(string $identifier): ?string
    {
        throw new Exception('Not implemented');
    }
}
