<?php

return [
    /*
    |--------------------------------------------------------------------------
    | JWT Configuration
    |--------------------------------------------------------------------------
    | El JWT_SECRET DEBE ser el mismo que usa el Auth Service (.NET).
    | Ambos servicios lo leen desde variables de entorno / docker-compose.
    */
    'secret'   => env('JWT_SECRET', ''),
    'issuer'   => env('JWT_ISSUER', 'GestorAuthService'),
    'audience' => env('JWT_AUDIENCE', 'GestorApp'),
];
