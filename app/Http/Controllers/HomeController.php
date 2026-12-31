<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Support\HomeStorySections;
use App\Support\TopBanner;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('home', $this->homeData());
    }

    public function mobile()
    {
        session(['currency' => 'LKR', 'country_code' => 'LK']);
        $data = $this->homeData();
        $announcement = TopBanner::get();
        $promotion = $data['featuredPromotion'];
        $products = fn ($items) => $items->map(fn ($item) => [
            'id' => $item->id,
            'slug' => $item->slug,
            'name' => $item->name,
            'brand' => $item->brand?->name,
            'image' => $item->image ? asset($item->image) : null,
            'pricing' => $item->pricingSummary(),
            'rating' => (float) $item->reviews_avg_rating,
            'reviews' => (int) $item->reviews_count,
            'link' => $item->url(),
        ])->values();

        return response()->json([
            'csrf' => csrf_token(),
            'announcement' => $announcement['enabled'] ? [
                ...array_intersect_key($announcement, array_flip(['text', 'button_text', 'color_start', 'color_end', 'text_color'])),
                'link' => TopBanner::linkUrl($announcement),
            ] : null,
            'promotion' => $promotion ? [
                'title' => $promotion->name,
                'eyebrow' => $promotion->promotion_label,
                'description' => $promotion->description,
                'image_url' => $promotion->image ? asset($promotion->image) : null,
                'button_url' => $data['featuredPromotionUrl'],
                'button_text' => 'Shop Now',
            ] : null,
            'stories' => collect($data['storySections'])->map(fn ($story) => $story['enabled']
                ? array_intersect_key($story, array_flip([
                    'title', 'title_highlight', 'eyebrow', 'description', 'button_text', 'button_url',
                    'media_type', 'image_url', 'image_alt', 'youtube_url', 'video_url',
                ])) : null),
            'categories' => collect($data['categories'])->map(fn ($category) => [
                'name' => $category->name,
                'image' => $category->image ? asset($category->image) : null,
                'link' => $category->url(),
            ])->values(),
            'brands_background' => $data['brandsBackgroundUrl'],
            'banners' => $data['banners']->map(fn ($banner) => [
                'image' => asset($banner->mobile_image ?: $banner->web_image),
                'title' => $banner->title,
                'link' => $banner->link,
            ]),
            'brands' => $data['brands']->map(fn ($brand) => [
                'slug' => $brand->slug,
                'name' => $brand->name,
                'image' => $brand->image ? asset($brand->image) : null,
                'link' => $brand->url(),
            ]),
            'new' => $products($data['newArrivals']),
            'sale' => $products($data['saleProducts']),
            'best' => $products($data['bestSellers']),
        ])->header('Cache-Control', 'private, no-store');
    }

    private function homeData(): array
    {
        $banners = Banner::where('status', true)
            ->orderBy('sort_order')
            ->latest()
            ->get();

        $bestSellers = Product::with(['brand', 'category', 'attributeValues'])->withAvg('reviews', 'rating')->withCount('reviews')
            ->where('status', true)
            ->where('is_best_seller', true)
            ->latest()
            ->take(12)
            ->get();

        if ($bestSellers->isEmpty()) {
            $bestSellers = Product::with(['brand', 'category', 'attributeValues'])->withAvg('reviews', 'rating')->withCount('reviews')
                ->where('status', true)
                ->latest()
                ->take(12)
                ->get();
        }

        $newArrivals = Product::with(['brand', 'category', 'attributeValues'])->withAvg('reviews', 'rating')->withCount('reviews')
            ->where('status', true)
            ->where('is_new_arrival', true)
            ->latest()
            ->take(12)
            ->get();

        if ($newArrivals->isEmpty()) {
            $newArrivals = Product::with(['brand', 'category', 'attributeValues'])->withAvg('reviews', 'rating')->withCount('reviews')
                ->where('status', true)
                ->latest()
                ->take(12)
                ->get();
        }

        // Selected in Admin > Featured > On Sale (max 4).
        $saleProducts = Product::with(['brand', 'category', 'attributeValues'])->withAvg('reviews', 'rating')->withCount('reviews')
            ->where('status', true)
            ->where('is_on_sale', true)
            ->latest()
            ->take(4)
            ->get();

        $featuredPromotion = null;

        if (Schema::hasTable('promotions')) {
            $featuredPromotion = Promotion::currentlyActive()
                ->with(['productTarget', 'brandTarget', 'categoryTarget', 'subCategoryTarget'])
                ->latest('starts_at')
                ->first();
        }

        // Only brands / categories with active products (empty ones are hidden until stocked).
        $brands = \App\Support\Catalog::brands()
            ->each(fn ($brand) => $brand->products_count = \App\Support\Catalog::productCount($brand))
            ->filter(fn ($brand) => $brand->products_count > 0)
            ->sortBy([['sort_order', 'asc'], ['id', 'asc']])  // Admin-defined brand order
            ->values();

        $categories = \App\Support\Catalog::menu()['categories'];

        return [
            'storySections' => HomeStorySections::forHome(),
            'banners' => $banners,
            'bestSellers' => $bestSellers,
            'newArrivals' => $newArrivals,
            'saleProducts' => $saleProducts,
            'featuredPromotion' => $featuredPromotion,
            'featuredPromotionUrl' => $featuredPromotion
                ? $this->promotionUrl($featuredPromotion)
                : route('shop'),
            'brands' => $brands,
            'brandsBackgroundUrl' => \App\Http\Controllers\Admin\HomeBrandsSettingController::backgroundUrl(),
            'categories' => $categories,
        ];
    }


    private function promotionUrl(Promotion $promotion): string
    {
        // Link straight to the clean URL; fall back to /shop if the target is gone or inactive.
        $target = match ($promotion->target_type) {
            'product' => $promotion->productTarget,
            'brand' => $promotion->brandTarget,
            'category' => $promotion->categoryTarget,
            'sub_category' => $promotion->subCategoryTarget,
            default => null,
        };

        if (! $target || ! $target->status) {
            return route('shop');
        }

        if ($target instanceof \App\Models\SubCategory && ! $target->category?->status) {
            return route('shop');
        }

        return $target->url();
    }
}
