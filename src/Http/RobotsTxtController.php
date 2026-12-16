<?php

declare(strict_types=1);

namespace LazyAnts\AgentReady\Http;

use Illuminate\Http\Request;
use LazyAnts\AgentReady\Robots\RobotsFile;
use Symfony\Component\HttpFoundation\Response;

final class RobotsTxtController
{
    public function __construct(private readonly RobotsFile $file) {}

    public function __invoke(Request $request): Response
    {
        $body = $this->file->merged();

        $response = new Response($body, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setPublic();
        $response->setMaxAge(3600);
        $response->setEtag(sha1($body));
        $response->isNotModified($request);

        return $response;
    }
}
