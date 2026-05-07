<?php

declare(strict_types=1);

namespace App\Modules\Packets\Http\Controllers;

use App\Modules\Packets\Models\Packet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

final class PacketController extends Controller
{
    public function count(): JsonResponse
    {
        return response()->json(['count' => Packet::query()->count()]);
    }

    public function index(): JsonResponse
    {
        return response()->json(Packet::query()->orderByDesc('updated_at')->limit(500)->get());
    }

    public function show(string $id): JsonResponse
    {
        return response()->json(Packet::query()->findOrFail($id));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.type' => 'required|in:document,export,report,letter,summary',
            'items.*.id' => 'required|string|max:36',
            'project_id' => 'nullable|uuid',
            'owner' => 'nullable|string',
        ]);

        return response()->json(Packet::create($data), 201);
    }
}
