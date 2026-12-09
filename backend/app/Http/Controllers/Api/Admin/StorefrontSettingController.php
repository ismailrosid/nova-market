<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\StoreSetting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StorefrontSettingController extends Controller
{
    public function show(): JsonResponse
    {
        $products = Product::with('primaryImage')
            ->where('status', 'active')
            ->orderBy('name')
            ->get()
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'image' => $p->primaryImage?->url,
            ]);

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Category $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'slug' => $c->slug,
            ]);

        $defaultProductId = StoreSetting::getValue('spotlight_product_id');
        if (! $defaultProductId || ! Product::where('status', 'active')->where('id', $defaultProductId)->exists()) {
            $defaultProductId = Product::where('status', 'active')
                ->where('is_featured', true)
                ->latest()
                ->value('id')
                ?? Product::where('status', 'active')->value('id');
        }

        return response()->json([
            'settings' => [
                'spotlight_product_id' => $defaultProductId ? (int) $defaultProductId : null,
                'spotlight_label' => StoreSetting::getValue('spotlight_label', 'Spotlight'),
                'spotlight_title' => StoreSetting::getValue('spotlight_title', ''),
                'spotlight_image' => StoreSetting::getValue('spotlight_image', ''),

                'promo1_badge' => StoreSetting::getValue('promo1_badge', 'Workspace Architecture'),
                'promo1_title' => StoreSetting::getValue('promo1_title', 'Tactile Precision for Your Desk'),
                'promo1_description' => StoreSetting::getValue(
                    'promo1_description',
                    'CNC-milled mechanical keyboards, merino wool mats, and CRI 97+ studio lighting.'
                ),
                'promo1_button_text' => StoreSetting::getValue('promo1_button_text', 'Explore Workspace'),
                'promo1_category_slug' => StoreSetting::getValue('promo1_category_slug', 'ruang-kerja-tech'),
                'promo1_image' => StoreSetting::getValue(
                    'promo1_image',
                    'https://images.unsplash.com/photo-1587829741301-dc798b83add3?auto=format&fit=crop&w=1000&q=80'
                ),

                'promo2_badge' => StoreSetting::getValue('promo2_badge', 'Carry & Travel'),
                'promo2_title' => StoreSetting::getValue('promo2_title', 'Built for Seamless Transit'),
                'promo2_description' => StoreSetting::getValue(
                    'promo2_description',
                    'Weatherproof ballistic nylon packs and modular organizers for studio-to-flight commutes.'
                ),
                'promo2_button_text' => StoreSetting::getValue('promo2_button_text', 'Shop Carry'),
                'promo2_category_slug' => StoreSetting::getValue('promo2_category_slug', 'tas-perjalanan'),
                'promo2_image' => StoreSetting::getValue(
                    'promo2_image',
                    'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=80'
                ),
            ],
            'products' => $products,
            'categories' => $categories,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'spotlight_product_id' => ['required', 'integer', 'exists:products,id'],
            'spotlight_label' => ['required', 'string', 'max:40'],
            'spotlight_title' => ['nullable', 'string', 'max:120'],
            'spotlight_image' => ['nullable', 'string', 'max:1000'],

            'promo1_badge' => ['required', 'string', 'max:60'],
            'promo1_title' => ['required', 'string', 'max:120'],
            'promo1_description' => ['required', 'string', 'max:300'],
            'promo1_button_text' => ['required', 'string', 'max:40'],
            'promo1_category_slug' => ['nullable', 'string', 'max:120'],
            'promo1_image' => ['nullable', 'string', 'max:1000'],

            'promo2_badge' => ['required', 'string', 'max:60'],
            'promo2_title' => ['required', 'string', 'max:120'],
            'promo2_description' => ['required', 'string', 'max:300'],
            'promo2_button_text' => ['required', 'string', 'max:40'],
            'promo2_category_slug' => ['nullable', 'string', 'max:120'],
            'promo2_image' => ['nullable', 'string', 'max:1000'],
        ]);

        foreach ($data as $key => $value) {
            StoreSetting::setValue($key, $value !== null ? (string) $value : '');
        }

        return response()->json([
            'message' => 'Storefront settings updated successfully.',
            'settings' => $data,
        ]);
    }
}
