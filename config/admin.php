<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Initial admin user (AdminUserSeeder)
    |--------------------------------------------------------------------------
    |
    | Credentials for the first Filament admin. In production ADMIN_PASSWORD
    | is required and must not be the default; outside production it falls
    | back to "password" so local/staging installs work out of the box.
    |
    */

    'name' => env('ADMIN_NAME', 'Diversey Administrator'),

    'email' => env('ADMIN_EMAIL', 'admin@diversey.test'),

    'password' => env('ADMIN_PASSWORD'),

];
