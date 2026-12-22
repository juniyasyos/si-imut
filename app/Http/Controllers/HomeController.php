<?php

namespace App\Http\Controllers;

class HomeController extends Controller
{
    public function __invoke()
    {
        if (auth()->check()) {
            return redirect('/siimut');
        }

        $ssoEnabled = config('nexaid.enabled', false) || config('iam.enabled', false) || env('USE_SSO', false);

        if ($ssoEnabled) {
            return redirect()->route(\Route::has('nexaid.login') ? 'nexaid.login' : 'sso.login');
        }

        return redirect('/siimut/login');
    }
}
