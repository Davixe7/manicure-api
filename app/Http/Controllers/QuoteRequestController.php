<?php

namespace App\Http\Controllers;

use App\Models\QuoteRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class QuoteRequestController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = QuoteRequest::query()->latest();

        if ($request->filled('status') && $request->string('status') !== 'all') {
            $query->where('status', $request->string('status'));
        }

        $quotes = $query->get()->map(function (QuoteRequest $quote) {
            return $this->formatQuote($quote);
        });

        return response()->json([
            'data' => $quotes,
        ]);
    }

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
            'data' => $this->formatQuote($quote),
        ], 201);
    }

    public function update(Request $request, QuoteRequest $quoteRequest): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:new,quoted,converted'],
            'quoted_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        $quoteRequest->update($validated);

        return response()->json([
            'message' => 'Cotización actualizada.',
            'data' => $this->formatQuote($quoteRequest),
        ]);
    }

    private function formatQuote(QuoteRequest $quote): array
    {
        return [
            'id' => $quote->id,
            'client_name' => $quote->client_name,
            'client_phone' => $quote->client_phone,
            'description' => $quote->description,
            'reference_image_url' => $quote->reference_image_path
                ? Storage::disk('public')->url($quote->reference_image_path)
                : null,
            'quoted_price' => $quote->quoted_price,
            'status' => $quote->status,
            'created_at' => $quote->created_at,
        ];
    }
}
