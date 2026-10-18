<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Tenant Registration Configuration
    |--------------------------------------------------------------------------
    |
    | Controls the initial institution and administrator registration endpoint.
    | By default in production, registration is disabled.
    |
    */

    'allow_tenant_registration' => env('ALLOW_TENANT_REGISTRATION', false),

    'tenant_registration_secret' => env('TENANT_REGISTRATION_SECRET', null),

    'tenant_registration_auto_close' => env('TENANT_REGISTRATION_AUTO_CLOSE', true),

];
