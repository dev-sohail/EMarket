<?php

namespace App\Modules\Content\Contracts;

use App\Models\Review;
use Illuminate\Database\Eloquent\Collection;

interface ReviewServiceInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Review;

    public function approve(string $id): Review;

    public function reject(string $id): Review;

    public function delete(string $id): bool;

    public function getProductReviews(string $productId): Collection;

    public function getPending(): Collection;
}
