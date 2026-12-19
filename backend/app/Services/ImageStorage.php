<?php

namespace App\Services;

use App\Exceptions\ApiException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/** Photos on the laptop's disk (storage/app/public). JPEG or PNG up to 5 MB (FR-9.2, FR-3.4). */
class ImageStorage
{
    public function store(UploadedFile $photo, string $folder): string
    {
        if (! in_array($photo->getMimeType(), ['image/jpeg', 'image/png'], true)
            || $photo->getSize() > config('rabesh.max_photo_kb') * 1024) {
            throw new ApiException('INVALID_PHOTO');
        }

        return $photo->store($folder, 'public');
    }

    public function delete(string $path): void
    {
        Storage::disk('public')->delete($path);
    }
}
