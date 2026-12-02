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
        });

        return response()->json([
            'data' => $designs,
        ]);
    }
}

