<?php

namespace App\Http\Action;

use App\Http\Http;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Request;
use Slim\Psr7\Response;

class HomeAction
{
    /**
     * @throws \JsonException
     */
    public function __invoke(Request $request, Response $response, array $args): ResponseInterface
    {
        return Http::json($response, ['Welcome to Label Print service!' => true], 200);
    }
}
