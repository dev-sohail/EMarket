<?php

namespace App\Modules\Catalog\Contracts;

use App\Models\Brand;
use Illuminate\Database\Eloquent\Collection;

interface BrandServiceInterface
{
    public function getAll(): Collection;

    public function getBySlug(string $slug): Brand;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Brand;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $id, array $data): Brand;

    public function toggleStatus(Brand $brand): Brand;

    public function toggleHome(Brand $brand): Brand;

    public function delete(string $id): bool;
}
