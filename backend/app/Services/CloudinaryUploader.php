<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

class CloudinaryUploader
{
    public function uploadDataUri(string $dataUri): string
    {
        $cloudName = config('services.cloudinary.cloud_name');
        $apiKey = config('services.cloudinary.api_key');
        $apiSecret = config('services.cloudinary.api_secret');

        if (! $cloudName || ! $apiKey || ! $apiSecret) {
            throw new HttpException(503, 'Le stockage des images n’est pas configuré.');
        }

        $resourceType = str_starts_with($dataUri, 'data:video/') ? 'video' : 'image';
        $timestamp = now()->timestamp;
        $publicId = (string) Str::uuid();
        $signature = sha1("public_id={$publicId}&timestamp={$timestamp}{$apiSecret}");
        $endpoint = "https://api.cloudinary.com/v1_1/{$cloudName}/{$resourceType}/upload";

        try {
            $response = Http::asMultipart()
                ->timeout(30)
                ->post($endpoint, [
                    'file' => $dataUri,
                    'api_key' => $apiKey,
                    'public_id' => $publicId,
                    'timestamp' => $timestamp,
                    'signature' => $signature,
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Cloudinary upload connection failed.', [
                'resource_type' => $resourceType,
            ]);

            throw new HttpException(502, 'Le service d’images est temporairement indisponible.', $exception);
        }

        if (! $response->successful()) {
            Log::warning('Cloudinary rejected a media upload.', [
                'resource_type' => $resourceType,
                'status' => $response->status(),
            ]);

            throw new HttpException(502, 'Cloudinary a refusé le média. Vérifiez sa configuration et son format.');
        }

        $secureUrl = $response->json('secure_url');
        $parsedUrl = is_string($secureUrl) ? parse_url($secureUrl) : false;

        if (
            ! is_array($parsedUrl)
            || ($parsedUrl['scheme'] ?? null) !== 'https'
            || ($parsedUrl['host'] ?? null) !== 'res.cloudinary.com'
            || strlen($secureUrl) > 255
        ) {
            Log::error('Cloudinary returned an invalid secure media URL.', [
                'resource_type' => $resourceType,
            ]);

            throw new HttpException(502, 'Cloudinary n’a pas renvoyé une URL média valide.');
        }

        return $secureUrl;
    }
}
