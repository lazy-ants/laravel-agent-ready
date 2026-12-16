<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Store
    |--------------------------------------------------------------------------
    | The name and one-line summary agents see first, for example in llms.txt.
    */
    'store' => [
        'name' => env('AGENT_READY_STORE_NAME', env('APP_NAME', 'Laravel')),
        'summary' => env('AGENT_READY_STORE_SUMMARY'),
    ],
];
