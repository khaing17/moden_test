<?php

namespace App\Http\Controllers;

use App\Models\ChatSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ChatSessionStateController extends Controller
{
    public function store(Request $request, string $session_uuid)
    {
        $validator = Validator::make($request->all(), [
            'state' => ['required', 'string', 'max:255'],
            'meta' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Invalid request payload',
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        $session = ChatSession::where('session_uuid', $session_uuid)->first();

        if (! $session) {
            return response()->json(['message' => 'Session not found'], 404);
        }

        $session->updateState($validated['state'], $validated['meta'] ?? []);

        return response()->json([
            'data' => [
                'session_uuid' => $session->session_uuid,
                'current_state' => $session->current_state,
                'meta' => $session->meta,
                'updated_at' => $session->updated_at,
            ],
        ]);
    }
}
