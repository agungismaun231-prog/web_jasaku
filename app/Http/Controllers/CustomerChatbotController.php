<?php

namespace App\Http\Controllers;

use App\Services\CustomerChatbotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerChatbotController extends Controller
{
    public function __construct(private readonly CustomerChatbotService $chatbotService)
    {
    }

    public function message(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => 'required|string|max:500',
        ], [
            'message.required' => 'Pesan tidak boleh kosong.',
            'message.max' => 'Pesan maksimal 500 karakter.',
        ]);

        $response = $this->chatbotService->reply($request->user(), $validated['message']);

        return response()->json($response);
    }
}
