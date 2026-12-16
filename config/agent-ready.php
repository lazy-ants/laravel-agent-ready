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

    /*
    |--------------------------------------------------------------------------
    | robots.txt for AI crawlers
    |--------------------------------------------------------------------------
    | Retrieval agents fetch a page to answer a user's request and are allowed.
    | Training agents collect data for model training and are blocked unless
    | `allow_training` is true. The default lists are examples from public vendor
    | documentation, not a complete or permanent list: review them yourself.
    | Robots rules are advisory and do not stop crawlers that ignore them.
    |
    | `file` is the existing robots.txt that the policy is merged into. Agents
    | that file already mentions keep its rules. `route` serves the merged result
    | at /robots.txt; leave it off if your web server serves public/robots.txt
    | directly and use `php artisan agent-ready:robots --write` instead.
    */
    'robots' => [
        'route' => false,
        'file' => null, // defaults to public_path('robots.txt')
        'retrieval_agents' => ['ChatGPT-User', 'OAI-SearchBot', 'PerplexityBot'],
        'training_agents' => ['GPTBot', 'Google-Extended', 'CCBot', 'Applebot-Extended', 'Bytespider'],
        'allow_training' => false,
        'disallow_paths' => ['/cart', '/checkout', '/account'],
        'sitemap' => null,
    ],

    /*
    |--------------------------------------------------------------------------
    | agent-ready:check
    |--------------------------------------------------------------------------
    | Eloquent model classes to scan. Each must implement
    | LazyAnts\AgentReady\Contracts\ProvidesProductSchema. Rows are read in
    | chunks of `chunk_size`, so large catalogs do not exhaust memory.
    */
    'check' => [
        'models' => [],
        'chunk_size' => 500,
    ],
];
