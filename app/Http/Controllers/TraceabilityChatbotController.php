<?php

namespace App\Http\Controllers;

use App\Services\TraceabilityChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TraceabilityChatbotController extends Controller
{
    public function __invoke(Request $request, TraceabilityChatbotService $chatbot): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
        ]);

        return response()->json([
            'answer' => $chatbot->reply($validated['question']),
        ]);
    }
}
