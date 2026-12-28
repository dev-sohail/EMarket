<?php

namespace App\Modules\Commerce\Contracts;

use App\Models\ProductReturn as ReturnModel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ReturnServiceInterface
{
    public function request(array $data): ReturnModel;

    public function approve(string $id, ?string $note = null): ReturnModel;

    public function reject(string $id, ?string $note = null): ReturnModel;

    public function receive(string $id, ?string $note = null): ReturnModel;

    public function complete(string $id, ?string $note = null): ReturnModel;

    public function getCustomerReturns(string $customerId): LengthAwarePaginator;

    public function getAll(array $filters = []): LengthAwarePaginator;
}
