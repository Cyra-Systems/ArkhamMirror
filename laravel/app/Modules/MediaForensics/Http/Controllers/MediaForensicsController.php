<?php

declare(strict_types=1);

namespace App\Modules\MediaForensics\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Http;

/**
 * Reverse-image / web-search wrappers around external APIs.
 * Keys are read from env: TINEYE_API_KEY, GOOGLE_VISION_API_KEY, SERPAPI_KEY.
 */
final class MediaForensicsController extends Controller
{
    public function count(): JsonResponse
    {
        return response()->json(['count' => 0]);
    }

    public function status(): JsonResponse
    {
        return response()->json([
            'tineye' => env('TINEYE_API_KEY') ? 'configured' : 'unconfigured',
            'google_vision' => env('GOOGLE_VISION_API_KEY') ? 'configured' : 'unconfigured',
            'serpapi' => env('SERPAPI_KEY') ? 'configured' : 'unconfigured',
        ]);
    }

    public function tineyeSearch(Request $request): JsonResponse
    {
        $request->validate(['image_url' => 'required|url']);
        $key = (string) env('TINEYE_API_KEY', '');
        if ($key === '') {
            return response()->json(['error' => 'TINEYE_API_KEY not configured'], 503);
        }
        $resp = Http::timeout(30)->withBasicAuth($key, '')->post('https://api.tineye.com/rest/search/', [
            'image_url' => $request->input('image_url'),
        ]);

        return response()->json([
            'status' => $resp->status(),
            'data' => $resp->json(),
        ]);
    }

    public function visionAnnotate(Request $request): JsonResponse
    {
        $request->validate([
            'image_uri' => 'required|string',
            'features' => 'nullable|array',
        ]);
        $key = (string) env('GOOGLE_VISION_API_KEY', '');
        if ($key === '') {
            return response()->json(['error' => 'GOOGLE_VISION_API_KEY not configured'], 503);
        }
        $features = (array) $request->input('features', [['type' => 'LABEL_DETECTION'], ['type' => 'WEB_DETECTION']]);
        $resp = Http::timeout(30)->post('https://vision.googleapis.com/v1/images:annotate?key='.$key, [
            'requests' => [[
                'image' => ['source' => ['imageUri' => $request->input('image_uri')]],
                'features' => $features,
            ]],
        ]);

        return response()->json([
            'status' => $resp->status(),
            'data' => $resp->json(),
        ]);
    }

    public function serpSearch(Request $request): JsonResponse
    {
        $request->validate(['q' => 'required|string']);
        $key = (string) env('SERPAPI_KEY', '');
        if ($key === '') {
            return response()->json(['error' => 'SERPAPI_KEY not configured'], 503);
        }
        $resp = Http::timeout(30)->get('https://serpapi.com/search', [
            'q' => $request->input('q'),
            'engine' => $request->input('engine', 'google'),
            'api_key' => $key,
        ]);

        return response()->json([
            'status' => $resp->status(),
            'data' => $resp->json(),
        ]);
    }
}
