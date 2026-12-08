<?php

namespace App\Modules\Catalog;

use App\Exceptions\DomainException;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Handles secure product photo uploads (actual MIME verification, random UUID name)
 * targeting either local `public` disk or S3-compatible Neon Object Storage.
 */
class ProductImageService
{
    /**
     * Allowed real MIME types mapped to safe canonical extensions.
     *
     * @var array<string, string>
     */
    private const ALLOWED_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Validate and store an uploaded product image, returning storage disk and key path.
     *
     * @return array{disk: string, path: string}
     *
     * @throws DomainException When file validation fails or storage write cannot complete.
     */
    public function store(UploadedFile $file): array
    {
        $realMime = $this->detectMime($file);
        if (! isset(self::ALLOWED_MIMES[$realMime])) {
            throw new DomainException(__('portal.errors.invalid_image_mime'), 'INVALID_IMAGE_MIME', 422);
        }

        $realPath = $file->getRealPath();
        $contents = $realPath !== false ? @file_get_contents($realPath) : false;
        if (! is_string($contents) || $contents === '') {
            throw new DomainException(__('portal.errors.image_upload_failed'), 'IMAGE_READ_FAILED', 422);
        }

        $extension = self::ALLOWED_MIMES[$realMime];
        $disk = (string) config('medifin.public_disk', 'public');
        $path = 'products/'.Str::uuid().'.'.$extension;

        // Avoid object-level ACL headers (`visibility => public`) rejected by S3-compatible private buckets (e.g. Neon Object Storage).
        $options = $disk === 's3' ? ['ContentType' => $realMime] : [];

        try {
            $written = Storage::disk($disk)->put($path, $contents, $options);
        } catch (Throwable $e) {
            Log::warning('Product image upload threw exception', [
                'disk' => $disk,
                'path' => $path,
                'error' => Str::limit($e->getMessage(), 200),
            ]);

            throw new DomainException(__('portal.errors.image_upload_failed'), 'STORAGE_WRITE_FAILED', 503);
        }

        if ($written !== true) {
            Log::warning('Product image upload returned false', [
                'disk' => $disk,
                'path' => $path,
            ]);

            throw new DomainException(__('portal.errors.image_upload_failed'), 'STORAGE_WRITE_FAILED', 503);
        }

        return [
            'disk' => $disk,
            'path' => $path,
        ];
    }

    /**
     * Safely delete an uploaded product image (never touches bundled `asset` SVG placeholders).
     */
    public function deleteExisting(Product $product): void
    {
        if (! $product->image_path || $product->image_disk === 'asset') {
            return;
        }

        if (str_starts_with($product->image_path, 'http://') || str_starts_with($product->image_path, 'https://')) {
            return;
        }

        $disk = $product->image_disk ?: (string) config('medifin.public_disk', 'public');

        try {
            if (Storage::disk($disk)->exists($product->image_path)) {
                Storage::disk($disk)->delete($product->image_path);
            }
        } catch (Throwable $e) {
            Log::warning('Failed to delete previous product image', [
                'disk' => $disk,
                'path' => $product->image_path,
                'error' => Str::limit($e->getMessage(), 200),
            ]);
        }
    }

    private function detectMime(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();
        if ($realPath !== false && function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = finfo_file($finfo, $realPath);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    return strtolower($detected);
                }
            }
        }

        return strtolower((string) $file->getMimeType());
    }
}
