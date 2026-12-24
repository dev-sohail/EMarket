<?php

namespace App\Modules\Catalog\Contracts;

use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;

interface CategoryServiceInterface
{
    public function getAllForAdmin(): Collection;

    public function getAll(): Collection;

    public function getTree(): Collection;

    public function getBySlug(string $slug): Category;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Category;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $id, array $data): Category;

    public function delete(string $id): bool;

    public function toggleStatus(Category $category): Category;

    public function getAllCategories(): Collection;

    public function getParentCategories(?string $excludeId = null);

    /**
     * @param  array<string, mixed>  $data
     */
    public function createCategory(array $data): Category;

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateCategory(Category $category, array $data): Category;

    public function deleteCategory(Category $category): bool;
}
