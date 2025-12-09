<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLocationRequest;
use App\Http\Requests\UpdateLocationRequest;
use App\Http\Resources\LocationResource;
use App\Models\Location;
use App\Services\GeocodingService;
use Illuminate\Http\JsonResponse;

class LocationController extends Controller
{
    protected GeocodingService $geo;

    public function __construct(GeocodingService $geo)
    {
        $this->geo = $geo;
        // middleware auth:sanctum jika perlu
    }

    public function index()
    {
        $locations = Location::latest()->paginate(20);
        return LocationResource::collection($locations);
    }

    public function show(Location $location)
    {
        return new LocationResource($location);
    }

    public function store(StoreLocationRequest $request): JsonResponse
    {
        $data = $request->validated();

        if (empty($data['latitude']) || empty($data['longitude'])) {
            [$lat, $lng] = $this->geo->geocode($data['address']);
            $data['latitude'] = $lat;
            $data['longitude'] = $lng;
        }

        $location = Location::create($data);

        return (new LocationResource($location))->response()->setStatusCode(201);
    }

    public function update(UpdateLocationRequest $request, Location $location): JsonResponse
    {
        $data = $request->validated();

        if (empty($data['latitude']) || empty($data['longitude'])) {
            [$lat, $lng] = $this->geo->geocode($data['address']);
            $data['latitude'] = $lat;
            $data['longitude'] = $lng;
        }

        $location->update($data);

        return (new LocationResource($location))->response()->setStatusCode(200);
    }

    public function destroy(Location $location): JsonResponse
    {
        $location->delete();
        return response()->json(['message' => 'Lokasi berhasil dihapus.']);
    }

    // optional reverse endpoint
    public function reverse(float $lat, float $lng): JsonResponse
    {
        $addr = $this->geo->reverseGeocode($lat, $lng);
        return response()->json(['address' => $addr]);
    }
}
