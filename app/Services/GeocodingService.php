<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeocodingService
{
    /**
     * Geocode address -> [lat, lng] or [null, null]
     */
    public function geocode(string $address): array
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => config('app.name') . ' (contact@example.com)'
            ])->timeout(10)->get('https://nominatim.openstreetmap.org/search', [
                'q' => $address,
                'format' => 'json',
                'limit' => 1,
            ]);

            if ($response->ok() && !empty($response[0])) {
                $lat = isset($response[0]['lat']) ? (float) $response[0]['lat'] : null;
                $lng = isset($response[0]['lon']) ? (float) $response[0]['lon'] : null;
                return [$lat ?: null, $lng ?: null];
            }
        } catch (\Throwable $e) {
            // optional: \Log::warning('Geocode error: '.$e->getMessage());
        }

        return [null, null];
    }

    /**
     * Reverse geocode lat/lng -> display_name string or empty string
     */
    public function reverseGeocode(float $lat, float $lng): string
    {
        try {
            $response = Http::withHeaders([
                'User-Agent' => config('app.name') . ' (contact@example.com)'
            ])->timeout(10)->get('https://nominatim.openstreetmap.org/reverse', [
                'lat' => $lat,
                'lon' => $lng,
                'format' => 'json',
            ]);

            if ($response->ok() && isset($response['display_name'])) {
                return $response['display_name'];
            }
        } catch (\Throwable $e) {
            // log if needed
        }

        return '';
    }
}
