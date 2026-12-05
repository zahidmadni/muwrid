<?php

namespace App\Services;

use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UploadStorage
{
    public static function storePublic(?UploadedFile $file, string $directory, ?string $name = null): ?string
    {
        if (! $file) {
            return null;
        }

        $disk = config('filesystems.public_image_disk');
        if (! in_array($disk, ['public', 'r2', 's3'], true)) {
            throw new \LogicException('Invalid public image disk.');
        }

        $path = self::storeFile($file, $directory, $disk, $name);

        if (! $path) {
            throw ValidationException::withMessages(['image' => __('catalog.upload_failed')]);
        }

        return $disk === 'public' ? $path : $disk.':'.$path;
    }

    public static function storePrivate(UploadedFile $file, string $directory, ?string $name = null): string|false
    {
        $disk = config('filesystems.private_image_disk');
        if ($disk === 'r2-private' && config('filesystems.disks.r2-private.bucket') === config('filesystems.disks.r2.bucket')) {
            throw new \LogicException('Protected images require a separate private bucket.');
        }

        $path = self::storeFile($file, $directory, $disk, $name);

        return $path && $disk === 'r2-private' ? $disk.':'.$path : $path;
    }

    public static function storeFile(UploadedFile $file, string $directory, string $disk = 'local', ?string $name = null): string|false
    {
        return $name === null ? $file->store($directory, $disk) : $file->storeAs($directory, $name, $disk);
    }

    /** @return array{FilesystemAdapter, string} */
    public static function privateLocation(string $path): array
    {
        $prefix = 'r2-private:';

        return str_starts_with($path, $prefix)
            ? [Storage::disk('r2-private'), substr($path, strlen($prefix))]
            : [Storage::disk('local'), $path];
    }

    public static function deletePrivate(string $path): void
    {
        [$disk, $key] = self::privateLocation($path);
        $disk->delete($key);
    }

    public static function delete(?string $path): void
    {
        if ($path) {
            [$disk, $key] = self::location($path);
            $disk->delete($key);
        }
    }

    public static function url(string $path): string
    {
        [$disk, $key] = self::location($path);

        return $disk->url($key);
    }

    /** @return array{FilesystemAdapter, string} */
    public static function location(string $path): array
    {
        $parts = explode(':', $path, 2);

        return count($parts) === 2 && in_array($parts[0], ['public', 'r2', 's3'], true)
            ? [Storage::disk($parts[0]), $parts[1]]
            : [Storage::disk('public'), $path];
    }
}
