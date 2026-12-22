<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class UserApplicationController extends Controller
{
    /**
     * Fetch applications accessible by the current user (app switcher).
     * In NexaID v2 PKCE mode, users switch applications from the NexaID portal.
     */
    public function index(): JsonResponse
    {
        if (! auth()->check()) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'User not authenticated',
            ], 401);
        }

        return response()->json([
            'success' => true,
            'portal_url' => rtrim((string) config('nexaid.issuer', ''), '/'),
            'applications' => [],
            'total' => 0,
        ]);
    }
}
