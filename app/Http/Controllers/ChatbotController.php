<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChatbotController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        abort_unless(config('chatbot.enabled'), 404);

        $data = $request->validate([
            'message' => ['required', 'string', 'max:'.config('chatbot.max_message_length')],
            'language' => ['sometimes', 'in:en,si'],
            'action' => ['sometimes', 'in:auto,help,search,recommend,faq,orders'],
            'query' => ['sometimes', 'string', 'max:100'],
            'topic' => ['sometimes', 'in:general,delivery,returns,payment'],
            'order_number' => ['nullable', 'string', 'max:80'],
            'previous' => ['sometimes', 'array', 'max:5'],
            'previous.*' => ['integer', 'min:1', 'distinct'],
        ]);

        try {
            $result = app(\App\Services\ChatbotService::class)->respond($request, $data);
            if ($result['products']) {
                app(\App\Services\CatalogSummary::class)->enhance($result, $data['language'] ?? 'en');
            }
        } catch (\Illuminate\Database\QueryException $e) {
            // Do not expose SQL, credentials, or customer data in chatbot responses.
            return response()->json(['message' => ($data['language'] ?? 'en') === 'si'
                ? 'දත්ත ලබාගත නොහැක. කරුණාකර පසුව උත්සාහ කරන්න.'
                : 'Store data is temporarily unavailable. Please try again later.'], 503)
                ->header('Cache-Control', 'no-store');
        }
        return response()->json($result)->header('Cache-Control', 'no-store, private');
    }
}
