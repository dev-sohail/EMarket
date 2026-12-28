<?php

namespace App\Modules\Catalog\Contracts;

use App\Models\Product;
use App\Models\ProductImage;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\UploadedFile;

interface ProductServiceInterface
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function search(array $filters): LengthAwarePaginator;

    public function getById(string $id): Product;

    public function getBySlug(string $slug): Product;

    public function getFeatured(int $limit = 8);

    public function getNewArrivals(int $limit = 8);

    public function getBestSellers(int $limit = 8);

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $id, array $data): Product;

    public function delete(string $id): bool;

    /**
     * @param  array<string, mixed>  $filters
     */
    public function getFilteredProducts(array $filters = []): LengthAwarePaginator;

    public function getCategoriesForSelect();

    public function getBrandsForSelect();

    public function getAttributesForSelect();

    public function toggleStatus(Product $product): Product;

    public function toggleFeatured(Product $product): Product;

    /**
     * @param  array<int, UploadedFile>  $files
     */
    public function uploadImages(Product $product, array $files): void;

    /**
     * @param  array<int, string>  $paths
     */
    public function attachLibraryImages(Product $product, array $paths): void;

    public function deleteImage(ProductImage $image): bool;

    public function setPrimaryImage(Product $product, ProductImage $image): ProductImage;

    /**
     * @param  array<int, string>  $imageIds
     */
    public function reorderImages(array $imageIds): void;

    /**
     * @param  array<string, mixed>  $cropData
     */
    public function cropImage(ProductImage $image, array $cropData): ProductImage;

    public function rotateImage(ProductImage $image): ProductImage;

    public function getTotalCustomers(): int;

    public function getTotalProducts(): int;

    public function getTopSellingProducts(int $limit = 5);
}
