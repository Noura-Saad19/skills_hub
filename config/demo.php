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

];
