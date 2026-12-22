<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use NexaId\Client\Http\Controllers\PkceAuthController;

class LogoutController extends Controller
{
    public function __invoke(Request $request)
    {
        if (config('nexaid.enabled', false)) {
            return app(PkceAuthController::class)->logout($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect(config('filament.path', '/siimut'))
            ->with('message', 'You have been logged out successfully.');
    }
}
