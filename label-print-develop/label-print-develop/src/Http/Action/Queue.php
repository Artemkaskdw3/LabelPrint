<?php

namespace App\Http\Action;

use App\Http\Http;

use Exception;
use JsonException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface as Request;

use Slim\Psr7\Response;

class Queue
{
    /**
     * @throws JsonException
     * @throws Exception
     */
    public function __invoke(Request $request, Response $response, array $args): ResponseInterface
    {
        $printer = (string)$request->getQueryParams()["printer"];
        if (!$printer)
        {
            return self::error($response, "no printer found in params", 400);
        }

        // Build the lp command
        $command = "lpq -P $printer 2>&1";

        // Execute the command
        $output = [];
        $returnCode = 0;
        exec($command, $output, $returnCode);

        // Log output for debugging (optional)
        if ($returnCode !== 0)
        {
            $message = "lpq command failed (code $returnCode): " . implode("\n", $output);
            error_log($message);
            return self::error($response, $message);
        }

        $message = "success (code $returnCode): " . implode("\n", $output);
        return self::success($response, $message);
    }

    /**
     * @throws JsonException
     */
    private function error(Response $response, string $txt, $status = 500): ResponseInterface
    {
        return Http::json($response, ["status" => "error", "message" => $txt], $status);
    }

    /**
     * @throws JsonException
     */
    private function success(Response $response, string $text): ResponseInterface
    {
        return Http::json($response, ["status" => "success", "message" => $text], 200);
    }

}
