<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\BrandResource;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\ShippingMethodResource;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\StoreSetting;
use Illuminate\Http\JsonResponse;

class StorefrontController extends Controller
{
    public function home(): JsonResponse
    {
        $categories = Category::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('sort_order')
            ->get();

        $featured = Product::with(['category', 'brand', 'primaryImage'])
            ->where('status', 'active')
            ->where('is_featured', true)
            ->latest()
            ->take(8)
            ->get();

        $trending = Product::with(['category', 'brand', 'primaryImage'])
            ->where('status', 'active')
            ->where('is_trending', true)
            ->orderByDesc('sold_count')
            ->take(8)
            ->get();

        $recommended = Product::with(['category', 'brand', 'primaryImage'])
            ->where('status', 'active')
            ->orderByDesc('rating_avg')
            ->orderByDesc('sold_count')
            ->take(8)
            ->get();

        $spotlightProductId = StoreSetting::getValue('spotlight_product_id');
        $spotlightProduct = $spotlightProductId
            ? Product::with('primaryImage')->where('status', 'active')->find($spotlightProductId)
            : null;

        if (! $spotlightProduct) {
            $spotlightProduct = $featured->first()
                ?? Product::with('primaryImage')->where('status', 'active')->first();
        }

        $spotlight = $spotlightProduct ? [
            'product_id' => $spotlightProduct->id,
            'label' => StoreSetting::getValue('spotlight_label', 'Spotlight'),
            'title' => StoreSetting::getValue('spotlight_title') ?: $spotlightProduct->name,
            'image' => StoreSetting::getValue('spotlight_image') ?: $spotlightProduct->primaryImage?->url,
            'slug' => $spotlightProduct->slug,
        ] : null;

        $promos = [
            'primary' => [
                'badge' => StoreSetting::getValue('promo1_badge', 'Workspace Architecture'),
                'title' => StoreSetting::getValue('promo1_title', 'Tactile Precision for Your Desk'),
                'description' => StoreSetting::getValue(
                    'promo1_description',
                    'CNC-milled mechanical keyboards, merino wool mats, and CRI 97+ studio lighting.'
                ),
                'button_text' => StoreSetting::getValue('promo1_button_text', 'Explore Workspace'),
                'category_slug' => StoreSetting::getValue('promo1_category_slug', 'ruang-kerja-tech'),
                'image' => StoreSetting::getValue(
                    'promo1_image',
                    'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=1000&q=80'
                ),
            ],
            'secondary' => [
                'badge' => StoreSetting::getValue('promo2_badge', 'Carry & Travel'),
                'title' => StoreSetting::getValue('promo2_title', 'Built for Seamless Transit'),
                'description' => StoreSetting::getValue(
                    'promo2_description',
                    'Weatherproof ballistic nylon packs and modular organizers for studio-to-flight commutes.'
                ),
                'button_text' => StoreSetting::getValue('promo2_button_text', 'Shop Carry'),
                'category_slug' => StoreSetting::getValue('promo2_category_slug', 'tas-perjalanan'),
                'image' => StoreSetting::getValue(
                    'promo2_image',
                    'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80'
                ),
            ],
        ];

        return response()->json([
            'spotlight' => $spotlight,
            'promos' => $promos,
            'categories' => CategoryResource::collection($categories),
            'featured' => ProductResource::collection($featured),
            'trending' => ProductResource::collection($trending),
            'recommended' => ProductResource::collection($recommended),
        ]);
    }

    public function categories(): JsonResponse
    {
        $categories = Category::where('is_active', true)
            ->withCount(['products' => fn ($q) => $q->where('status', 'active')])
            ->orderBy('sort_order')
            ->get();

        return response()->json([
            'data' => CategoryResource::collection($categories),
        ]);
    }

    public function brands(): JsonResponse
    {
        $brands = Brand::where('is_active', true)->orderBy('name')->get();

        return response()->json([
            'data' => BrandResource::collection($brands),
        ]);
    }

    public function shippingMethods(): JsonResponse
    {
        $methods = ShippingMethod::where('is_active', true)->orderBy('price')->get();

        return response()->json([
            'data' => ShippingMethodResource::collection($methods),
        ]);
    }
}
