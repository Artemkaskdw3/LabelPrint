<?php

use App\Helper;
use Slim\Factory\AppFactory;
use App\Http;
use Psr\Http\Message\ServerRequestInterface;

require __DIR__ . '/../vendor/autoload.php';

error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_STRICT & ~E_DEPRECATED);
http_response_code(500);
$loglevel = false;

//set env
Helper::setenv('../.env');
Helper::setenv('../.env.local');

if ((string)getenv("APP_ENV") == 'DEV')
{
    $loglevel = true;
}

$app = AppFactory::create();
// Add Routing Middleware
$app->addRoutingMiddleware();

// Define Custom Error Handler (json)
$customErrorHandler = function (
    ServerRequestInterface $request,
    Throwable              $exception,
    bool                   $displayErrorDetails,
    bool                   $logErrors,
    bool                   $logErrorDetails
) use ($app)
{

    $payload = ['status' => 'error', 'message' => $exception->getMessage(), 'trace' => $exception->getTraceAsString()];
    $response = $app->getResponseFactory()->createResponse();
    $response->getBody()->write(
        json_encode($payload, JSON_UNESCAPED_UNICODE)
    );
    error_log(json_encode($payload));
    return $response->withHeader('Content-Type', 'application/json')->withStatus($exception->getCode());
};

$errorMiddleware = $app->addErrorMiddleware($loglevel, true, true);
//$errorMiddleware->setDefaultErrorHandler($customErrorHandler);

$app->get('/', Http\Action\HomeAction::class);
$app->get('/ping', [Http\Action\LabelPrint::class, 'ping']);
$app->post('/v1/print', [Http\Action\LabelPrint::class, 'print']);
$app->get('/v1/queue', Http\Action\Queue::class);
$app->get('/v1/printer/list', [Http\Action\LabelPrint::class, 'list']);
$app->get('/v1/printer/status', [Http\Action\LabelPrint::class, 'status']);

$app->run();
