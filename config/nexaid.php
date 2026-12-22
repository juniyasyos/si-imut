<?php

return [
    'enabled' => (bool) env('NEXAID_ENABLED', true),

    // NexaID v2 Identity Provider base URL
    'issuer' => rtrim((string) env('NEXAID_ISSUER', 'http://127.0.0.1:8010'), '/'),

    // Optional internal URL for server-to-server token exchange & JWKS fetch
    'backchannel_base_url' => rtrim((string) env('NEXAID_BACKCHANNEL_URL', env('NEXAID_ISSUER', 'http://127.0.0.1:8010')), '/'),

    // Registered Application Credentials (confidential or public_pkce)
    'client_id' => (string) env('NEXAID_CLIENT_ID', ''),
    'client_secret' => env('NEXAID_CLIENT_SECRET'),
    'redirect_uri' => (string) env('NEXAID_REDIRECT_URI', ''),
    'scopes' => (string) env('NEXAID_SCOPES', 'openid profile email iam'),

    // Asymmetric JWKS Verification (supports EdDSA Ed25519 & RS256 automatically)
    'jwks_cache_ttl' => (int) env('NEXAID_JWKS_CACHE_TTL', 300),
    'clock_skew_leeway' => (int) env('NEXAID_CLOCK_SKEW_LEEWAY', 30),

    // Local User Provisioning (Zero Filament dependency)
    'guard' => (string) env('NEXAID_GUARD', 'web'),
    'user_model' => (string) env('NEXAID_USER_MODEL', 'App\\Models\\User'),
    'identifier_field' => (string) env('NEXAID_IDENTIFIER_FIELD', 'nip'),
    'default_redirect_after_login' => (string) env('NEXAID_AFTER_LOGIN', '/'),
    'post_logout_redirect_uri' => (string) env('NEXAID_POST_LOGOUT_REDIRECT_URI', ''),
    'sync_spatie_roles' => (bool) env('NEXAID_SYNC_ROLES', true),

    // Route registration
    'routes' => [
        'login' => '/sso/login',
        'callback' => '/sso/callback',
        'logout' => '/sso/logout',
        'backchannel_logout' => '/api/nexaid/backchannel-logout',
    ],

    // Opt-in client health status sharing for NexaID monitoring.
    'health' => [
        'enabled' => (bool) env('NEXAID_HEALTH_ENABLED', true),
        'endpoint' => '/api/nexaid/health',
        'check_database' => (bool) env('NEXAID_HEALTH_CHECK_DB', true),
        'check_cache' => (bool) env('NEXAID_HEALTH_CHECK_CACHE', true),
        'include_details' => (bool) env('NEXAID_HEALTH_INCLUDE_DETAILS', true),
        'require_backchannel_auth' => (bool) env('NEXAID_HEALTH_REQUIRE_AUTH', false),
    ],
];
