<?php

namespace App\Modules\Content\Contracts;

use App\Models\Media;
use Illuminate\Http\UploadedFile;

interface MediaLibraryServiceInterface
{
    public function folderFor(string $category): string;

    public function normalizeCategory(string $category, ?UploadedFile $file = null): string;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function store(
        UploadedFile $file,
        string $category,
        array $attributes = [],
        bool $compress = false,
        int $maxWidth = 1400,
        int $quality = 82,
        ?string $subfolder = null
    ): Media;

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function replace(
        Media $media,
        UploadedFile $file,
        string $category,
        array $attributes = [],
        bool $compress = false,
        int $maxWidth = 1400,
        int $quality = 82,
        ?string $subfolder = null
    ): Media;

    public function organizePath(mixed $path, ?string $category = null): ?string;

    public function inferCategory(string $path, ?string $hint = null, ?string $mime = null): string;

    public function isReferenced(
        string $path,
        ?string $exceptBannerId = null,
        ?string $exceptMediaId = null
    ): bool;

    public function deleteIfUnreferenced(
        ?string $path,
        ?string $exceptBannerId = null,
        ?string $exceptMediaId = null
    ): void;
}
