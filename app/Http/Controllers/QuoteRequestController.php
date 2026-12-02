<?php

namespace App\Http\Controllers;

use App\Models\QuoteRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class QuoteRequestController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'client_name' => ['required', 'string', 'max:150'],
            'client_phone' => ['required', 'string', 'max:40'],
            'description' => ['required', 'string', 'max:2000'],
            'reference_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $imagePath = null;
        if ($request->hasFile('reference_image')) {
            $imagePath = $request->file('reference_image')->store('quotes', 'public');
        }

        $quote = QuoteRequest::create([
            'client_name' => $validated['client_name'],
            'client_phone' => $validated['client_phone'],
            'reference_image_path' => $imagePath,
            'description' => $validated['description'],
            'status' => 'new',
        ]);

        return response()->json([
            'message' => 'Solicitud de cotización enviada correctamente.',
            'data' => [
                'id' => $quote->id,
                'client_name' => $quote->client_name,
                'client_phone' => $quote->client_phone,
                'description' => $quote->description,
                'reference_image_url' => $imagePath ? Storage::disk('public')->url($imagePath) : null,
                'status' => $quote->status,
                'created_at' => $quote->created_at,
            ],
        ], 201);
    }
}
