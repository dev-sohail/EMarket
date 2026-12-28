<?php

namespace App\Http\Controllers\Store;

use App\Http\Controllers\Controller;
use App\Models\FlashSale;
use App\Modules\Catalog\Contracts\BannerPresentationServiceInterface;
use App\Modules\Catalog\Contracts\BrandServiceInterface;
use App\Modules\Catalog\Contracts\CategoryServiceInterface;
use App\Modules\Catalog\Contracts\ProductServiceInterface;

class HomeController extends Controller
{
    public function __construct(
        protected ProductServiceInterface $productService,
        protected CategoryServiceInterface $categoryService,
        protected BrandServiceInterface $brandService,
        protected BannerPresentationServiceInterface $banners
    ) {}

    public function index()
    {
        $featuredProducts = $this->productService->getFeatured(8);
        $newArrivals = $this->productService->getNewArrivals(8);
        $bestSellers = $this->productService->getBestSellers(8);
        $categories = $this->categoryService->getTree();
        $brands = $this->brandService->getAll();

        // Variables stay plural because each placement is now a collection of
        // live slides (multiple banners and/or carousel images).
        $homepageBanners = $this->banners->slides('homepage');
        $promotionalBanners = $this->banners->slides('promotional');
        $saleBanners = $this->banners->slides('sale');
        $footerBanners = $this->banners->slides('footer');

        $flashSales = FlashSale::active()
            ->with(['products' => function ($q) {
                $q->where('is_active', true)->with('images')->limit(4);
            }])
            ->latest()
            ->limit(3)
            ->get();

        return view('store.home', compact(
            'featuredProducts',
            'newArrivals',
            'bestSellers',
            'categories',
            'brands',
            'homepageBanners',
            'promotionalBanners',
            'saleBanners',
            'footerBanners',
            'flashSales',
        ));
    }
}
