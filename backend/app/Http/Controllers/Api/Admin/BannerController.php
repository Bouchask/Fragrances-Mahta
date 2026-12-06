<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Services\CloudinaryUploader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BannerController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Banner::query()->orderBy('sort_order')->orderByDesc('id')->get(),
        ]);
    }

    public function store(Request $request, CloudinaryUploader $cloudinary): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'images' => ['required', 'array', 'min:1', 'max:4'],
            'images.*' => [
                'required',
                'string',
                'max:4000000',
                'regex:/^data:(?:image\/(?:jpeg|jpg|png|gif|webp)|video\/(?:mp4|webm|quicktime));base64,[A-Za-z0-9+\/]+=*$/',
            ],
        ]);

        if (array_sum(array_map('strlen', $validated['images'])) > 4000000) {
            throw ValidationException::withMessages([
                'images' => 'La taille totale des fichiers ne peut pas dépasser 4 Mo.',
            ]);
        }

        $imageUrls = array_map(
            fn (string $image): string => $cloudinary->uploadDataUri($image),
            $validated['images'],
        );
        $title = $validated['title'] ?? null;

        if (DB::connection()->getDriverName() === 'pgsql') {
            $banners = Banner::hydrate(DB::select(<<<'SQL'
                WITH current_order AS (
                    SELECT COALESCE(MAX(sort_order), 0) AS max_order
                    FROM banners
                ),
                requested_urls AS (
                    SELECT image_url, ordinal
                    FROM jsonb_array_elements_text(?::jsonb)
                        WITH ORDINALITY AS image_list(image_url, ordinal)
                ),
                inserted AS (
                    INSERT INTO banners (
                        title, image_url, sort_order, is_active, created_at, updated_at
                    )
                    SELECT ?, requested_urls.image_url,
                        current_order.max_order + requested_urls.ordinal::integer,
                        TRUE, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                    FROM current_order
                    CROSS JOIN requested_urls
                    RETURNING id, title, image_url, sort_order, is_active, created_at, updated_at
                )
                SELECT * FROM inserted ORDER BY sort_order
                SQL, [
                json_encode($imageUrls, JSON_THROW_ON_ERROR),
                $title,
            ]))->all();
        } else {
            $banners = DB::transaction(function () use ($imageUrls, $title): array {
                $nextOrder = (int) Banner::query()->max('sort_order');
                $created = [];

                foreach ($imageUrls as $imageUrl) {
                    $nextOrder++;
                    $created[] = Banner::query()->create([
                        'title' => $title,
                        'image_url' => $imageUrl,
                        'sort_order' => $nextOrder,
                        'is_active' => true,
                    ]);
                }

                return $created;
            });
        }

        return response()->json(['data' => $banners], 201);
    }

    public function update(Request $request, Banner $banner): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0'],
            'is_active' => ['required', 'boolean'],
        ]);

        $banner->update($validated);

        return response()->json(['data' => $banner->fresh()]);
    }

    public function destroy(Banner $banner): JsonResponse
    {
        $banner->delete();

        return response()->json(['message' => 'Bannière supprimée.']);
    }
}
