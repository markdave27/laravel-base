<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Deployment mode
    |--------------------------------------------------------------------------
    |
    | "local" - one organisation, one database (private company / on-premise).
    | "saas"  - many client organisations (tenants) on one deployment.
    |
    | Chosen once by `php artisan base:install`.
    |
    */

    'mode' => env('BASE_MODE', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Feature defaults
    |--------------------------------------------------------------------------
    |
    | Boot-time defaults. Once the settings screens exist these are overridden
    | by the values stored in the database and changed from the System panel.
    |
    */

    'features' => [
        'registration' => (bool) env('BASE_REGISTRATION', false),
        'email_verification' => (bool) env('BASE_EMAIL_VERIFICATION', true),
        'password_reset' => (bool) env('BASE_PASSWORD_RESET', true),
    ],

    /*
    |--------------------------------------------------------------------------
    | Modules
    |--------------------------------------------------------------------------
    |
    | A module with no stored status uses this default. Modules listed under
    | "core" can never be disabled from the Module Manager.
    |
    */

    'modules' => [
        'enabled_by_default' => true,
        'core' => [],
    ],

];
