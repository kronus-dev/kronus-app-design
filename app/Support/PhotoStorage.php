<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

/**
 * Stores material photos on the public disk, shrunk and compressed.
 */
class PhotoStorage
{
    public const MAX_SIDE = 1600;

    public const QUALITY = 80;

    /** Resize to at most 1600 px, re-encode as JPEG and store. Returns the disk path. */
    public function store(UploadedFile $file, string $directory): string
    {
        $image = (new ImageManager(new Driver))->read($file->getRealPath());
        $image->scaleDown(self::MAX_SIDE, self::MAX_SIDE);

        $path = trim($directory, '/').'/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($path, (string) $image->toJpeg(self::QUALITY));

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
