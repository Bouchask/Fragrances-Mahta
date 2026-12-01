<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Collection;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class StorefrontController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $collections = Collection::query()
            ->withCount(['products as products_count' => fn (Builder $query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'image_data', 'description']);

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
                'image_data',
                'description',
                'is_active',
                'colors',
                'updated_at',
            ]);

        $banners = Banner::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get(['id', 'title', 'image_data']);

        return response()->json([
            'data' => [
                'banners' => $banners,
                'collections' => $collections,
                'products' => $products,
            ],
        ]);
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::query()
            ->where('is_active', true)
            ->where('slug', $slug)
            ->with('collection:id,name,slug')
            ->firstOrFail();

        return response()->json(['data' => $product]);
    }
}
