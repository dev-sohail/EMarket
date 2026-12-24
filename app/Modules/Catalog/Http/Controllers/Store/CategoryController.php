<?php

namespace App\Modules\Catalog\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    public function show(Request $request, Category $category)
    {
        abort_unless($category->is_active, 404);

        $category->load(['children', 'parent']);

        $query = Product::with(['images', 'variants', 'categories', 'flashSales', 'campaigns',
            'reviews' => fn ($q) => $q->where('status', 'approved')])
            ->withCount(['reviews as reviews_count' => fn ($q) => $q->where('status', 'approved')])
            ->published()
            ->whereHas('categories', fn ($q) => $q->where('categories._id', $category->getKey()));

        // Brand filter
        $brandSlugs = $request->input('brands', []);
        if (! empty($brandSlugs)) {
            $brandIds = Brand::whereIn('slug', $brandSlugs)->pluck('_id');
            $query->whereHas('brands', fn ($q) => $q->whereIn('brands._id', $brandIds));
        }

        // Price range filter
        $minPrice = $request->input('min_price');
        $maxPrice = $request->input('max_price');
        if ($minPrice !== null && $minPrice !== '') {
            $query->where('base_price', '>=', (float) $minPrice);
        }
        if ($maxPrice !== null && $maxPrice !== '') {
            $query->where('base_price', '<=', (float) $maxPrice);
        }

        $sort = $request->input('sort', 'default');
        match ($sort) {
            'newest' => $query->latest(),
            'price_asc' => $query->orderBy('base_price'),
            'price_desc' => $query->orderByDesc('base_price'),
            default => $query->latest(),
        };

        $products = $query->paginate(15)->withQueryString();

        $subcategories = $category->children()->active()->orderBy('sort_order')->get();

        return view('store.category.show', compact('category', 'products', 'subcategories'));
    }
}
