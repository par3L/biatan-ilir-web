<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Initial Super Admin
    |--------------------------------------------------------------------------
    |
    | The first administrator account created by InitialDataSeeder on a fresh
    | deployment (`php artisan db:seed --class=InitialDataSeeder`). Leave the
    | password empty to have a strong one generated and printed once during
    | seeding, then changed on first login.
    |
    */

    'admin' => [
        'name' => env('INITIAL_ADMIN_NAME', 'Administrator Sistem'),
        'email' => env('INITIAL_ADMIN_EMAIL', 'admin@biatanilir.desa.id'),
        'password' => env('INITIAL_ADMIN_PASSWORD'),
    ],

];
