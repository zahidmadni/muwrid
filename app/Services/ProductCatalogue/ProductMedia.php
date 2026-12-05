<?php

namespace App\Services\ProductCatalogue;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Services\UploadStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

final class ProductMedia
{
    private const ENCRYPTED_R2_PREFIX = 'encrypted-r2:';

    public const IMAGE_RULE = 'required|image|mimes:jpeg,jpg,png,webp|max:2048|dimensions:max_width=5000,max_height=5000';

    public static function stage(UploadedFile $image): array
    {
        $path = self::storeProductImage($image);

        if (! str_contains($path, ':')) {
            $path = 'public:'.$path;
        }

        return ['path' => $path, 'mime' => $image->getMimeType()];
    }

    public static function storeProductImage(?UploadedFile $image): ?string
    {
        if (! $image) {
            return null;
        }

        if (! function_exists('imagecreatefromstring')) {
            throw new \RuntimeException('Product thumbnails require PHP GD.');
        }

        $bytes = $image->get();
        $source = $bytes !== false ? @imagecreatefromstring($bytes) : false;
        $temporary = tmpfile();
        if (! $temporary) {
            throw ValidationException::withMessages(['image' => __('catalog.upload_failed')]);
        }

        $thumbnailPath = null;
        try {
            if (! $source) {
                throw ValidationException::withMessages(['image' => __('catalog.upload_failed')]);
            }

            $width = imagesx($source);
            $height = imagesy($source);
            $scale = min(1, 360 / max($width, $height));
            $thumbnail = imagescale($source, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
            $tempPath = stream_get_meta_data($temporary)['uri'];
            $extension = $image->extension();
            $written = $thumbnail && match ($extension) {
                'jpg', 'jpeg' => imagejpeg($thumbnail, $tempPath, 86),
                'png' => imagepng($thumbnail, $tempPath),
                'webp' => imagewebp($thumbnail, $tempPath, 84),
                default => false,
            };
            if (! $written || ! filesize($tempPath)) {
                throw ValidationException::withMessages(['image' => __('catalog.upload_failed')]);
            }

            $filename = Str::uuid().'.'.$extension;
            $thumbnailFile = new UploadedFile($tempPath, $filename, $image->getMimeType(), null, true);
            $thumbnailPath = UploadStorage::storePublic($thumbnailFile, 'products/thumb', $filename);

            return UploadStorage::storePublic($image, 'products', $filename);
        } catch (\Throwable $exception) {
            UploadStorage::delete($thumbnailPath);
            throw $exception;
        } finally {
            fclose($temporary);
        }
    }

    public static function thumbnailUrl(?string $path): ?string
    {
        $thumbnail = self::thumbnailPath($path);

        return $thumbnail ? UploadStorage::url($thumbnail) : null;
    }

    public static function deleteProductImage(?string $path): void
    {
        UploadStorage::delete($path);
        UploadStorage::delete(self::thumbnailPath($path));
    }

    private static function thumbnailPath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (preg_match('~^((?:public:|r2:|s3:)?products/)([0-9a-f-]{36}\.(?:jpe?g|png|webp))$~D', $path, $matches)) {
            return $matches[1].'thumb/'.$matches[2];
        }

        return preg_match('~^((?:public:|r2:|s3:)?products/[0-9a-f-]{36})/main\.(?:jpe?g|png|webp)$~D', $path, $matches)
            ? $matches[1].'/thumbnail.webp'
            : null;
    }

    public static function response(ProductImage $image): Response
    {
        $headers = [
            'Content-Type' => $image->mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ];

        if (str_starts_with($image->path, self::ENCRYPTED_R2_PREFIX)) {
            $key = substr($image->path, strlen(self::ENCRYPTED_R2_PREFIX));
            $ciphertext = Storage::disk('r2')->get($key);
            abort_if($ciphertext === null, 404);

            return response(Crypt::decryptString($ciphertext), 200, $headers);
        }

        if (str_starts_with($image->path, 'public:')) {
            [$disk, $key] = UploadStorage::location($image->path);
            abort_unless($disk->exists($key), 404);

            return $disk->response($key, headers: $headers);
        }

        if ($url = self::publicUrl($image->path)) {
            return redirect()->away($url, 302, ['Cache-Control' => 'private, no-store']);
        }

        [$disk, $key] = UploadStorage::privateLocation($image->path);
        abort_unless($disk->exists($key), 404);

        return $disk->response($key, headers: $headers);
    }

    public static function publicUrl(string $path): ?string
    {
        return str_starts_with($path, 'r2:') || str_starts_with($path, 's3:') || str_starts_with($path, 'public:')
            ? UploadStorage::url($path)
            : null;
    }

    public static function attach(Product $product, User $actor, array $images): array
    {
        if (ProductImage::where('product_id', $product->id)->where('created_at', '>=', now()->subDay())->count() + count($images) > 24) {
            throw ValidationException::withMessages(['gallery_ids' => __('product-workflow.image_upload_limit')]);
        }

        return array_map(fn ($image) => ProductImage::create([
            ...$image, 'product_id' => $product->id, 'uploaded_by' => $actor->id,
        ])->id, $images);
    }

    public static function discard(array $images): void
    {
        foreach ($images as $image) {
            $path = $image['path'];
            if (str_starts_with($path, self::ENCRYPTED_R2_PREFIX)) {
                Storage::disk('r2')->delete(substr($path, strlen(self::ENCRYPTED_R2_PREFIX)));
            } elseif (self::publicUrl($path)) {
                self::deleteProductImage($path);
            } else {
                UploadStorage::deletePrivate($path);
            }
        }
    }
}
