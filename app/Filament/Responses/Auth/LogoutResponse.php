<?php

namespace App\Filament\Responses\Auth;

use Filament\Facades\Filament;
use Filament\Http\Responses\Auth\Contracts\LogoutResponse as LogoutResponseContract;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector as IlluminateRedirector;
use Illuminate\Support\Facades\Log;
use Livewire\Features\SupportRedirects\Redirector;

class LogoutResponse implements LogoutResponseContract
{
    /**
     * Return an appropriate HTTP response after the user has been logged out by
     * the Filament `LogoutController`.
     *
     * When the application is configured in SSO mode we do not send the user back
     * to the panel login page; instead we hand them off to the IAM client so the
     * external identity provider can be notified and any additional cleanup can
     * occur (`/iam/logout` route).
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse|\Livewire\Features\SupportRedirects\Redirector
     */
    public function toResponse($request): RedirectResponse | Redirector
    {
        if (config('nexaid.enabled', false)) {
            $refreshToken = $request->session()->get('nexaid.refresh_token');
            if (is_string($refreshToken) && $refreshToken !== '' && class_exists(\NexaId\Client\Services\OidcPkceClient::class)) {
                try {
                    app(\NexaId\Client\Services\OidcPkceClient::class)->revokeToken($refreshToken, 'refresh_token');
                } catch (\Throwable) {
                    // Best-effort revocation; local logout already completed
                }
            }

            $postLogoutUrl = (string) config('nexaid.post_logout_redirect_uri', '');
            if ((bool) config('nexaid.global_logout', false)) {
                $issuer = rtrim((string) config('nexaid.issuer', ''), '/');
                if ($issuer !== '') {
                    $params = array_filter([
                        'client_id' => (string) config('nexaid.client_id', ''),
                        'post_logout_redirect_uri' => $postLogoutUrl,
                    ], static fn (string $v): bool => $v !== '');

                    $query = $params !== [] ? '?' . http_build_query($params) : '';

                    return redirect()->away($issuer . '/oauth2/logout' . $query);
                }
            }

            if ($postLogoutUrl !== '') {
                return redirect()->away($postLogoutUrl);
            }

            return redirect('/');
        }

        // Legacy v1 IAM fallback
        $ssoEnabled = config('iam.enabled', false) || env('USE_SSO', false);

        if ($ssoEnabled) {
            Log::info('SSO logout: redirecting to IAM logout route');
            if (\Route::has('iam.iam.logout')) {
                return redirect()->route('iam.iam.logout');
            }

            return redirect('/iam/logout');
        }

        return redirect(config('filament.path', '/siimut'));
    }
}
