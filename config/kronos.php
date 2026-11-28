<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Simulated current user
    |--------------------------------------------------------------------------
    |
    | There is no login yet. Every screen acts as this foreman. Swap the
    | App\Support\CurrentUser binding for an auth-backed one later.
    |
    */

    'current_user' => [
        'id' => env('KRONOS_USER_ID'),
        'name' => env('KRONOS_USER_NAME', 'Aníbal Lourenço'),
        'role' => env('KRONOS_USER_ROLE', 'Encarregado'),
    ],

    /*
    | Show developer-only tools (e.g. advancing an order's status) in the UI.
    */

    'dev_tools' => (bool) env('KRONOS_DEV_TOOLS', env('APP_ENV') === 'local'),

    /*
    | Filesystem disk for material photos. "public" locally; on Laravel Cloud,
    | the name of the attached (public) bucket's disk, e.g. "photos".
    */

    'photos_disk' => env('KRONOS_PHOTOS_DISK', 'public'),

];
