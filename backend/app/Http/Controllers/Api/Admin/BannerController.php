<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Banner;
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

    public function store(Request $request): JsonResponse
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

        if (DB::connection()->getDriverName() === 'pgsql') {
            $banners = Banner::hydrate(DB::select(<<<'SQL'
                WITH current_order AS (
                    SELECT COALESCE(MAX(sort_order), 0) AS max_order
                    FROM banners
                ),
                requested_images AS (
                    SELECT image_data, ordinal
                    FROM jsonb_array_elements_text(?::jsonb)
                        WITH ORDINALITY AS image_list(image_data, ordinal)
                ),
                inserted AS (
                    INSERT INTO banners (
                        title, image_data, sort_order, is_active, created_at, updated_at
                    )
                    SELECT ?, requested_images.image_data,
                        current_order.max_order + requested_images.ordinal::integer,
                        TRUE, CURRENT_TIMESTAMP, CURRENT_TIMESTAMP
                    FROM current_order
                    CROSS JOIN requested_images
                    RETURNING id, title, image_data, sort_order, is_active, created_at, updated_at
                )
                SELECT * FROM inserted ORDER BY sort_order
                SQL, [
                    json_encode($validated['images'], JSON_THROW_ON_ERROR),
                    $validated['title'] ?? null,
                ]))->all();
        } else {
            $banners = DB::transaction(function () use ($validated): array {
                $nextOrder = (int) Banner::query()->max('sort_order');
                $created = [];

                foreach ($validated['images'] as $image) {
                    $nextOrder++;
                    $created[] = Banner::query()->create([
                        'title' => $validated['title'] ?? null,
                        'image_data' => $image,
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
