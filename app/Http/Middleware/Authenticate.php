<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Get the path the user should be redirected to when they are not authenticated.
     */
    protected function redirectTo(Request $request): ?string
    {
        if (! $request->expectsJson()) {
            // Check if NexaID / IAM SSO is enabled
            if (config('nexaid.enabled', false) || config('iam.enabled', false) || env('USE_SSO', false)) {
                // Redirect to SSO login
                return \Illuminate\Support\Facades\Route::has('nexaid.login')
                    ? route('nexaid.login')
                    : route('sso.login');
            }

            // Check if Filament login exists
            if (\Illuminate\Support\Facades\Route::has('filament.siimut.auth.login')) {
                return route('filament.siimut.auth.login');
            }

            // Fallback to sso login path (safe even if route not registered)
            return '/sso/login';
        }

        return null;
    }
}
