<?php

namespace App\Http\Controllers;

use App\Models\Design;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DesignController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Design::query()->with('service:id,name,base_price,duration_minutes');

        if ($request->filled('category') && $request->string('category') !== 'all') {
            $query->where('category', $request->string('category'));
        }

        if ($request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        $designs = $query->latest()->get()->map(function (Design $design) {
            return $this->formatDesign($design);
        });

        return response()->json([
            'data' => $designs,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['nullable', 'exists:services,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'image_path' => ['required', 'string', 'max:255'],
            'estimated_price' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:600'],
            'is_featured' => ['nullable', 'boolean'],
        ]);

        $design = Design::create([
            'service_id' => $validated['service_id'] ?? null,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'image_path' => $validated['image_path'],
            'estimated_price' => $validated['estimated_price'] ?? null,
            'duration_minutes' => $validated['duration_minutes'] ?? 120,
            'is_featured' => $validated['is_featured'] ?? false,
        ]);

        $design->load('service:id,name,base_price,duration_minutes');

        return response()->json([
            'data' => $this->formatDesign($design),
        ], 201);
    }

    public function update(Request $request, Design $design): JsonResponse
    {
        $validated = $request->validate([
            'service_id' => ['nullable', 'exists:services,id'],
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:255'],
            'image_path' => ['required', 'string', 'max:255'],
            'estimated_price' => ['nullable', 'numeric', 'min:0'],
            'duration_minutes' => ['required', 'integer', 'min:15', 'max:600'],
            'is_featured' => ['boolean'],
        ]);

        $design->update($validated);
        $design->load('service:id,name,base_price,duration_minutes');

        return response()->json([
            'data' => $this->formatDesign($design),
        ]);
    }

    public function destroy(Design $design): JsonResponse
    {
        $design->delete();

        return response()->json([
            'message' => 'Diseño eliminado.',
        ]);
    }

    private function formatDesign(Design $design): array
    {
        return [
            'id' => $design->id,
            'service_id' => $design->service_id,
            'title' => $design->title,
            'category' => $design->category,
            'image_path' => $design->image_path,
            'image_url' => $design->image_url,
            'estimated_price' => $design->estimated_price,
            'duration_minutes' => $design->duration_minutes ?? $design->service?->duration_minutes ?? 120,
            'is_featured' => $design->is_featured,
            'service' => $design->service,
        ];
    }
}
