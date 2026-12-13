<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\StoreSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

class SocialLinksController extends Controller
{
    public function show(): JsonResponse
    {
        $settings = Schema::hasTable('store_settings') ? StoreSettings::query()->find(1) : null;

        return response()->json(['data' => $this->settingsPayload($settings)]);
    }

    public function update(Request $request): JsonResponse
    {
        if (! Schema::hasTable('store_settings')) {
            throw new HttpException(503, 'Appliquez la migration store_settings avant d’enregistrer les liens sociaux.');
        }

        $validated = $request->validate([
            'instagram_url' => ['nullable', 'url', 'starts_with:https://', 'max:2048'],
            'facebook_url' => ['nullable', 'url', 'starts_with:https://', 'max:2048'],
            'tiktok_url' => ['nullable', 'url', 'starts_with:https://', 'max:2048'],
            'top_ticker_text' => ['sometimes', 'nullable', 'string', 'max:300'],
            'bottom_ticker_text' => ['sometimes', 'nullable', 'string', 'max:300'],
            'whatsapp_message' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);

        if (
            (array_key_exists('top_ticker_text', $validated) || array_key_exists('bottom_ticker_text', $validated))
            && (! Schema::hasColumn('store_settings', 'top_ticker_text') || ! Schema::hasColumn('store_settings', 'bottom_ticker_text'))
        ) {
            throw new HttpException(503, 'Appliquez la migration des bandeaux promotionnels avant de les enregistrer.');
        }

        if (array_key_exists('whatsapp_message', $validated) && ! Schema::hasColumn('store_settings', 'whatsapp_message')) {
            throw new HttpException(503, 'Appliquez la migration du message WhatsApp avant de l’enregistrer.');
        }

        $settings = StoreSettings::query()->find(1) ?? new StoreSettings(['id' => 1]);
        foreach (['instagram_url', 'facebook_url', 'tiktok_url', 'top_ticker_text', 'bottom_ticker_text', 'whatsapp_message'] as $field) {
            if (array_key_exists($field, $validated)) {
                $settings->{$field} = $validated[$field];
            }
        }
        $settings->save();

        return response()->json(['data' => $this->settingsPayload($settings)]);
    }

    private function settingsPayload(?StoreSettings $settings): array
    {
        $defaults = config('storefront.social_links', []);
        $lines = config('storefront.announcement_lines', []);

        if ($settings) {
            return [
                'instagram_url' => $settings->instagram_url,
                'facebook_url' => $settings->facebook_url,
                'tiktok_url' => $settings->tiktok_url,
                'top_ticker_text' => $settings->top_ticker_text ?? $lines['top'] ?? '',
                'bottom_ticker_text' => $settings->bottom_ticker_text ?? $lines['bottom'] ?? '',
                'whatsapp_message' => $settings->whatsapp_message ?? config('storefront.whatsapp_message'),
            ];
        }

        return [
            'instagram_url' => $defaults['instagram_url'] ?? null,
            'facebook_url' => $defaults['facebook_url'] ?? null,
            'tiktok_url' => $defaults['tiktok_url'] ?? null,
            'top_ticker_text' => $lines['top'] ?? '',
            'bottom_ticker_text' => $lines['bottom'] ?? '',
            'whatsapp_message' => config('storefront.whatsapp_message'),
        ];
    }
}
