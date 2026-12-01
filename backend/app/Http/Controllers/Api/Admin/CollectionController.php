<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Collection;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CollectionController extends Controller
{
    public function index(): JsonResponse
    {
        $collections = Collection::query()
            ->withCount('products')
            ->orderBy('name')
            ->paginate(50);

        return response()->json([
            'data' => [
                'items' => $collections->items(),
                'pagination' => [
                    'current_page' => $collections->currentPage(),
                    'last_page' => $collections->lastPage(),
                    'total' => $collections->total(),
                ],
            ],
        ]);
    }

    public function show(Collection $collection): JsonResponse
    {
        return response()->json(['data' => $collection]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateCollection($request);
        $validated['slug'] = $this->uniqueSlug($validated['name']);
        $collection = Collection::query()->create($validated);

        return response()->json(['data' => $collection], 201);
    }

    public function update(Request $request, Collection $collection): JsonResponse
    {
        $validated = $this->validateCollection($request);

        if ($collection->name !== $validated['name']) {
            $validated['slug'] = $this->uniqueSlug($validated['name']);
        }

        $collection->update($validated);

        return response()->json(['data' => $collection->fresh()]);
    }

    public function destroy(Collection $collection): JsonResponse
    {
        if ($collection->products()->exists()) {
            return response()->json([
                'message' => 'Cette collection contient des produits. Déplacez-les ou supprimez-les avant de continuer.',
            ], 409);
        }

        $collection->delete();

        return response()->json(['message' => 'Collection supprimée.']);
    }

    private function validateCollection(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'image_data' => [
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
        $base = Str::slug($name) ?: 'collection';
        $slug = $base;
        $suffix = 2;

        while (Collection::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
