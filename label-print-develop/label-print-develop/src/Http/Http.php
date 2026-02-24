<?php

namespace App\Http;

use JsonException;
use Psr\Http\Message\ResponseInterface;

class Http
{
    /**
     * @param ResponseInterface $response
     * @param (mixed|string|true)[] $data
     * @param int $status
     * @return ResponseInterface
     * @throws JsonException
     */
    public static function json(ResponseInterface $response, array $data, int $status): ResponseInterface
    {
        $response->getBody()->write(json_encode($data, JSON_THROW_ON_ERROR));
        return $response->withHeader('Content-Type', 'application/json')->withStatus($status);
    }
}
