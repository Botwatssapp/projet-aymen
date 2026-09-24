<?php

declare(strict_types=1);

namespace App\Domains\Media\Services;

use App\Domains\Media\Models\Media;
use App\Domains\Users\Models\User;
use Illuminate\Http\UploadedFile;

class MediaService
{
    public function store(
        UploadedFile $file,
        string $collection = 'default',
        ?User $uploader = null,
        ?string $alt = null,
    ): Media {
        $disk = (string) config('filesystems.default');
        $path = $file->store('media/'.$collection, $disk);

        [$width, $height] = $this->dimensions($file);

        return Media::create([
            'disk' => $disk,
            'path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'extension' => $file->getClientOriginalExtension(),
            'size' => $file->getSize(),
            'width' => $width,
            'height' => $height,
            'alt' => $alt,
            'collection' => $collection,
            'user_id' => $uploader?->getKey(),
        ]);
    }

    public function delete(Media $media): void
    {
        \Illuminate\Support\Facades\Storage::disk($media->disk)->delete($media->path);
        $media->delete();
    }

    /**
     * @return array{0: int|null, 1: int|null}
     */
    private function dimensions(UploadedFile $file): array
    {
        if (! str_starts_with((string) $file->getMimeType(), 'image/')) {
            return [null, null];
        }

        $info = @getimagesize($file->getRealPath());

        return $info === false ? [null, null] : [(int) $info[0], (int) $info[1]];
    }
}
