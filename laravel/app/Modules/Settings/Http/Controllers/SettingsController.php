<?php

declare(strict_types=1);

namespace App\Modules\Settings\Http\Controllers;

use App\Modules\Settings\Services\SettingsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class SettingsController extends Controller
{
    public function __construct(
        private readonly SettingsService $service,
    ) {}

    public function index(string $group): JsonResponse
    {
        return response()->json(['group' => $group, 'values' => $this->service->group($group)]);
    }

    public function show(string $group, string $key): JsonResponse
    {
        $v = $this->service->get($group, $key);
        if ($v === null) {
            return response()->json(['error' => 'not found'], 404);
        }

        return response()->json(['group' => $group, 'key' => $key, 'value' => $v]);
    }

    public function store(Request $request, string $group, string $key): JsonResponse
    {
        $data = $request->validate([
            'value' => 'required',
            'type' => 'nullable|in:string,int,float,bool,json,array',
            'is_secret' => 'nullable|boolean',
        ]);
        $row = $this->service->set(
            $group,
            $key,
            $data['value'],
            (string) ($data['type'] ?? 'string'),
            (bool) ($data['is_secret'] ?? false),
        );

        return response()->json($row, 200);
    }

    public function destroy(string $group, string $key): JsonResponse
    {
        $ok = $this->service->delete($group, $key);

        return response()->json(['deleted' => $ok], $ok ? 200 : 404);
    }

    public function count(): JsonResponse
    {
        return response()->json(['count' => \App\Modules\Settings\Models\Setting::query()->count()]);
    }
}
