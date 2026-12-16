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

    /*
    |--------------------------------------------------------------------------
    | llms.txt
    |--------------------------------------------------------------------------
    | `sections` are written by hand, `providers` are classes implementing
    | LazyAnts\AgentReady\Contracts\ProvidesLlmsSections. Both are rendered,
    | static sections first. Links must be absolute http(s) URLs.
    */
    'llms' => [
        'enabled' => true,
        'path' => 'llms.txt',
        'middleware' => [],
        'max_age' => 3600,
        'content_type' => 'text/plain; charset=utf-8',
        'sections' => [
            // ['title' => 'Policies', 'links' => [
            //     ['title' => 'Returns', 'url' => 'https://example.com/returns', 'description' => '30 days'],
            // ]],
        ],
        'providers' => [],
    ],
];
