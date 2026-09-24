<?php

declare(strict_types=1);

namespace App\Domains\Media\Http\Controllers;

use App\Domains\Media\Models\Media;
use App\Domains\Media\Services\MediaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MediaController
{
    public function __construct(private readonly MediaService $media) {}

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,avif,pdf'],
            'collection' => ['nullable', 'string', 'max:64'],
            'alt' => ['nullable', 'string', 'max:255'],
        ]);

        $media = $this->media->store(
            $request->file('file'),
            $validated['collection'] ?? 'default',
            $request->user(),
            $validated['alt'] ?? null,
        );

        return ApiResponse::created([
            'id' => $media->uuid,
            'path' => $media->path,
            'url' => $media->url(),
            'mime_type' => $media->mime_type,
            'size' => $media->size,
            'width' => $media->width,
            'height' => $media->height,
        ], 'Fichier téléversé.');
    }

    public function destroy(string $uuid): JsonResponse
    {
        $media = Media::where('uuid', $uuid)->firstOrFail();
        $this->media->delete($media);

        return ApiResponse::message('Fichier supprimé.');
    }
}
