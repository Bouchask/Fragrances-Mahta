<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Collection;
use App\Models\Product;
use App\Models\StoreSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class StorefrontController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $collections = Collection::query()
            ->withCount(['products as products_count' => fn (Builder $query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'image_url', 'description']);

        $products = Product::query()
            ->where('is_active', true)
            ->with('collection:id,name,slug')
            ->latest('updated_at')
            ->get([
                'id',
                'collection_id',
                'name',
                'slug',
                'price',
                'original_price',
                'quantity',
                'image_url',
                'description',
                'is_active',
                'colors',
                'updated_at',
            ]);

        $banners = Banner::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'title', 'image_url']);
        $settings = Schema::hasTable('store_settings') ? StoreSettings::query()->find(1) : null;
        $defaultSocialLinks = config('storefront.social_links', []);
        $defaultAnnouncementLines = config('storefront.announcement_lines', []);
        $socialLinks = $settings ? [
            'instagram_url' => $settings->instagram_url,
            'facebook_url' => $settings->facebook_url,
            'tiktok_url' => $settings->tiktok_url,
        ] : [
            'instagram_url' => $defaultSocialLinks['instagram_url'] ?? null,
            'facebook_url' => $defaultSocialLinks['facebook_url'] ?? null,
            'tiktok_url' => $defaultSocialLinks['tiktok_url'] ?? null,
        ];

        return response()->json([
            'data' => [
                'banners' => $banners,
                'collections' => $collections,
                'products' => $products,
                'social_links' => $socialLinks,
                'announcement_lines' => [
                    'top' => $settings?->top_ticker_text ?? $defaultAnnouncementLines['top'] ?? '',
                    'bottom' => $settings?->bottom_ticker_text ?? $defaultAnnouncementLines['bottom'] ?? '',
                ],
                'whatsapp_message' => $settings?->whatsapp_message ?? config('storefront.whatsapp_message'),
            ],
        ])->header('Cache-Control', 'public, max-age=60, s-maxage=60, stale-while-revalidate=300');
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->with('collection:id,name,slug')
            ->firstOrFail();

        return response()->json(['data' => $product])
            ->header('Cache-Control', 'public, max-age=60, s-maxage=60, stale-while-revalidate=300');
    }
}
