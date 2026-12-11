<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo mode
    |--------------------------------------------------------------------------
    |
    | A demo installation shows the sample content and says on every page that
    | it is a demo. Off unless DEMO_MODE is set, so a normal installation
    | behaves exactly as it did before this flag existed. The banner and the
    | skills-hub:demo-seed command both read this value.
    |
    */

    'enabled' => filter_var(env('DEMO_MODE', false), FILTER_VALIDATE_BOOLEAN),

    /*
    |--------------------------------------------------------------------------
    | The demo accounts
    |--------------------------------------------------------------------------
    |
    | The seeder creates these two and the banner prints the same values, so a
    | visitor can open the link and try either side without signing up. One
    | place, so the banner and the seeder cannot drift apart. Both accounts are
    | made verified, because the app asks a student to verify before an exam.
    |
    */

    'accounts' => [
        'student' => [
            'name' => 'Demo Student',
            'email' => env('DEMO_STUDENT_EMAIL', 'student@skillshub.test'),
            'password' => env('DEMO_STUDENT_PASSWORD', 'student123'),
            'role' => 'student',
        ],
        'admin' => [
            'name' => 'Demo Admin',
            'email' => env('DEMO_ADMIN_EMAIL', 'admin@skillshub.test'),
            'password' => env('DEMO_ADMIN_PASSWORD', 'admin123'),
            'role' => 'admin',
        ],
    ],

];
