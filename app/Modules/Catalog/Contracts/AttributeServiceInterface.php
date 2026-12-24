<?php

namespace App\Modules\Catalog\Contracts;

use App\Models\Attribute;
use Illuminate\Database\Eloquent\Collection;

interface AttributeServiceInterface
{
    public function getAll(): Collection;

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Attribute;

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(string $id, array $data): Attribute;

    public function delete(string $id): bool;
}
