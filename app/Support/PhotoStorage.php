<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Stores material photos, shrunk and compressed, on the photos disk
 * (config('kronos.photos_disk'): "public" locally, a bucket in production).
 */
class PhotoStorage
{
    public const MAX_SIDE = 1600;

    public const QUALITY = 80;

    public static function disk(): Filesystem
    {
        return Storage::disk(config('kronos.photos_disk'));
    }

    public static function url(string $path): string
    {
        return self::disk()->url($path);
    }

    /** Resize to at most 1600 px, re-encode as JPEG and store. Returns the disk path. */
    public function store(UploadedFile $file, string $directory): string
    {
        $image = (new ImageManager(new Driver))->read($file->getRealPath());
        $image->scaleDown(self::MAX_SIDE, self::MAX_SIDE);

        $path = trim($directory, '/').'/'.Str::uuid().'.jpg';
        self::disk()->put($path, (string) $image->toJpeg(self::QUALITY));

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            self::disk()->delete($path);
        }
    }
}
