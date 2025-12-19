<?php

use App\Http\Controllers\ChatSessionStateController;
use Illuminate\Support\Facades\Route;

Route::post('chat-sessions/{session_uuid}/state', [ChatSessionStateController::class, 'store']);
