<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\CloudinaryUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'collection_id' => ['nullable', 'integer', 'exists:collections,id'],
            'visibility' => ['nullable', Rule::in(['active', 'inactive'])],
            'stock' => ['nullable', Rule::in(['available', 'low', 'out'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $products = Product::query()
            ->with('collection:id,name')
            ->select([
                'id', 'collection_id', 'name', 'slug', 'price', 'original_price',
                'quantity', 'image_url', 'description', 'colors', 'is_active', 'created_at',
            ])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->whereRaw(
                'LOWER(name) LIKE ?',
                ['%'.mb_strtolower($search).'%'],
            ))
            ->when($filters['collection_id'] ?? null, fn ($query, $collectionId) => $query->where('collection_id', $collectionId))
            ->when($filters['visibility'] ?? null, fn ($query, $visibility) => $query->where('is_active', $visibility === 'active'))
            ->when($filters['stock'] ?? null, function ($query, $stock): void {
                match ($stock) {
                    'available' => $query->where('quantity', '>', 0),
                    'low' => $query->whereBetween('quantity', [1, 5]),
                    'out' => $query->where('quantity', 0),
                };
            })
            ->orderBy('name')
            ->paginate($filters['per_page'] ?? 50);

        return response()->json([
            'data' => [
                'items' => $products->items(),
                'pagination' => [
                    'current_page' => $products->currentPage(),
                    'last_page' => $products->lastPage(),
                    'total' => $products->total(),
                ],
            ],
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(['data' => $product->load('collection:id,name')]);
    }

    public function store(Request $request, CloudinaryUploader $cloudinary): JsonResponse
    {
        $validated = $this->validateProduct($request);
        $image = $validated['image'] ?? null;
        unset($validated['image']);

        if ($image !== null) {
            $validated['image_url'] = $cloudinary->uploadDataUri($image);
        }

        $validated['slug'] = $this->uniqueSlug($validated['name']);
        $product = Product::query()->create($validated);

        return response()->json(['data' => $product->load('collection:id,name')], 201);
    }

    public function update(Request $request, Product $product, CloudinaryUploader $cloudinary): JsonResponse
    {
        $validated = $this->validateProduct($request);
        $image = $validated['image'] ?? null;
        unset($validated['image']);

        if ($image !== null) {
            $validated['image_url'] = $cloudinary->uploadDataUri($image);
        }

        if ($product->name !== $validated['name']) {
            $validated['slug'] = $this->uniqueSlug($validated['name']);
        }

        $product->update($validated);

        return response()->json(['data' => $product->fresh()->load('collection:id,name')]);
    }

    public function destroy(Product $product): JsonResponse
    {
        if (OrderItem::query()->where('product_id', $product->id)->exists()) {
            return response()->json([
                'message' => 'Ce produit apparaît dans des commandes. Désactivez-le au lieu de le supprimer.',
            ], 409);
        }

        $product->delete();

        return response()->json(['message' => 'Produit supprimé.']);
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'collection_id' => ['required', 'integer', 'exists:collections,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999.99'],
            'original_price' => ['nullable', 'numeric', 'min:0', 'max:99999999.99'],
            'quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:10000'],
            'colors' => ['sometimes', 'array', 'max:30'],
            'colors.*' => ['string', 'max:80'],
            'is_active' => ['required', 'boolean'],
            'image' => [
                'sometimes',
                'nullable',
                'string',
                'max:4000000',
                'regex:/^data:image\/(?:jpeg|jpg|png|gif|webp);base64,[A-Za-z0-9+\/]+=*$/',
            ],
        ]);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produit';
        $slug = $base;
        $suffix = 2;

        while (Product::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
