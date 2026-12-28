<?php

namespace App\Modules\Catalog\Contracts;

use Illuminate\Support\Collection;

interface BannerPresentationServiceInterface
{
    public function slides(string $position): Collection;
}
